#!/usr/bin/env php
<?php

declare(strict_types=1);

namespace App\Interfacing;

/*
 * Read-only Vite manifest size report for public/provider.
 *
 * Bytes are file sizes on disk. gzip_estimate is gzencode() of those bytes,
 * not a served or transferred size. This report does not rebuild, delete,
 * or compare against a budget.
 *
 * Distinct JS/CSS totals use one canonical path per resolved file. Manifest
 * input may use backslash separators. Canonical realpath containment uses
 * the native separator: on POSIX a backslash is a literal name character.
 * On Windows the comparison normalizes separators and ignores case.
 */

final class ProviderBundleSizeReport
{
    /**
     * @return array{
     *     entries: list<array{key: string, file: string, bytes: int}>,
     *     distinct_js_css: list<array{file: string, bytes: int, gzip_estimate: int}>,
     *     distinct_js_css_bytes: int,
     *     distinct_js_css_gzip_estimate_bytes: int
     * }
     */
    public static function fromDirectory(string $outputDir): array
    {
        $root = realpath($outputDir);
        if (false === $root || !is_dir($root)) {
            throw new \RuntimeException('provider output directory is missing: '.$outputDir);
        }

        $manifestReal = self::resolveManifest($root);
        $decoded = json_decode(self::readBytes($manifestReal, 'manifest.json'), true);
        if (!is_array($decoded)) {
            throw new \RuntimeException('manifest.json must be a JSON object');
        }

        $entries = [];
        $distinct = [];
        foreach ($decoded as $key => $meta) {
            if (!is_string($key) || !is_array($meta) || !is_string($meta['file'] ?? null) || '' === $meta['file']) {
                throw new \RuntimeException('manifest entry is missing a file path: '.(is_string($key) ? $key : 'unknown'));
            }

            $referenced = [$meta['file']];
            foreach (['css', 'assets'] as $field) {
                if (!array_key_exists($field, $meta)) {
                    continue;
                }
                if (!is_array($meta[$field])) {
                    throw new \RuntimeException('manifest entry has an invalid '.$field.' list: '.$key);
                }
                foreach ($meta[$field] as $extra) {
                    if (!is_string($extra) || '' === $extra) {
                        throw new \RuntimeException('manifest entry has an invalid '.$field.' path: '.$key);
                    }
                    $referenced[] = $extra;
                }
            }

            foreach ($referenced as $relative) {
                $real = self::resolveInside($root, $relative);
                $canonical = self::canonicalRelative($root, $real);
                if (1 !== preg_match('/\.(js|css)$/i', $canonical)) {
                    continue;
                }
                $identity = self::distinctIdentity($canonical);
                if (isset($distinct[$identity])) {
                    continue;
                }
                $contents = self::readBytes($real, $relative);
                $distinct[$identity] = [
                    'file' => $canonical,
                    'bytes' => strlen($contents),
                    'gzip_estimate' => self::gzipEstimate($contents, $relative),
                ];
            }

            $entryReal = self::resolveInside($root, $meta['file']);
            $entryBytes = filesize($entryReal);
            if (false === $entryBytes) {
                throw new \RuntimeException('unable to read manifest file: '.$meta['file']);
            }
            $entries[] = [
                'key' => $key,
                'file' => self::canonicalRelative($root, $entryReal),
                'bytes' => $entryBytes,
            ];
        }

        ksort($distinct);
        usort($entries, static fn (array $left, array $right): int => $left['key'] <=> $right['key']);
        $distinctRows = array_values($distinct);

        return [
            'entries' => $entries,
            'distinct_js_css' => $distinctRows,
            'distinct_js_css_bytes' => array_sum(array_column($distinctRows, 'bytes')),
            'distinct_js_css_gzip_estimate_bytes' => array_sum(array_column($distinctRows, 'gzip_estimate')),
        ];
    }

    /**
     * True when a resolved path stays inside a resolved directory.
     *
     * Native realpath separators are left unchanged. On POSIX a backslash is
     * a literal name character. $normalizeSeparators is the synthetic Windows
     * mode: it rewrites backslashes before the prefix check. Case folding
     * applies on Windows, or when $caseInsensitive is passed explicitly.
     */
    public static function resolvedPathStaysInside(string $root, string $target, ?bool $caseInsensitive = null, ?bool $normalizeSeparators = null): bool
    {
        $caseInsensitive ??= 'Windows' === PHP_OS_FAMILY;
        $normalizeSeparators ??= 'Windows' === PHP_OS_FAMILY;
        $rootNorm = self::containmentForm($root, $normalizeSeparators);
        $targetNorm = self::containmentForm($target, $normalizeSeparators);
        $rootNorm = rtrim($rootNorm, '/');
        if ('' === $rootNorm || '' === $targetNorm) {
            return false;
        }
        if ($caseInsensitive) {
            $rootNorm = strtolower($rootNorm);
            $targetNorm = strtolower($targetNorm);
        }

        return str_starts_with($targetNorm, $rootNorm.'/');
    }

    public static function format(string $outputDir, array $report): string
    {
        $lines = ['[provider-bundle-size] output='.$outputDir];
        foreach ($report['entries'] as $entry) {
            $lines[] = sprintf('entry %s file=%s bytes=%d', $entry['key'], $entry['file'], $entry['bytes']);
        }
        foreach ($report['distinct_js_css'] as $file) {
            $lines[] = sprintf(
                'js_css %s bytes=%d gzip_estimate=%d',
                $file['file'],
                $file['bytes'],
                $file['gzip_estimate'],
            );
        }
        $lines[] = 'distinct_js_css_files='.count($report['distinct_js_css']);
        $lines[] = 'distinct_js_css_bytes='.$report['distinct_js_css_bytes'];
        $lines[] = 'distinct_js_css_gzip_estimate_bytes='.$report['distinct_js_css_gzip_estimate_bytes'];
        $lines[] = 'gzip_estimate is gzencode of the file bytes, not a transferred size';

        return implode("\n", $lines)."\n";
    }

    private static function resolveManifest(string $root): string
    {
        $candidate = $root.DIRECTORY_SEPARATOR.'manifest.json';
        if (!is_file($candidate)) {
            throw new \RuntimeException('missing manifest file: manifest.json');
        }

        $real = realpath($candidate);
        if (false === $real || !self::resolvedPathStaysInside($root, $real)) {
            throw new \RuntimeException('manifest path escapes provider output: manifest.json');
        }

        return $real;
    }

    private static function resolveInside(string $root, string $relative): string
    {
        $normalized = self::normalizeRelative($relative);
        $candidate = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $normalized);
        if (!is_file($candidate)) {
            throw new \RuntimeException('missing manifest file: '.$relative);
        }

        $real = realpath($candidate);
        if (false === $real || !self::resolvedPathStaysInside($root, $real)) {
            throw new \RuntimeException('manifest path escapes provider output: '.$relative);
        }

        return $real;
    }

    private static function normalizeRelative(string $relative): string
    {
        $normalized = str_replace('\\', '/', $relative);
        if ('' === $normalized || str_contains($normalized, "\0") || str_starts_with($normalized, '/') || 1 === preg_match('#^[A-Za-z]:#', $normalized)) {
            throw new \RuntimeException('manifest path escapes provider output: '.$relative);
        }

        $parts = [];
        foreach (explode('/', $normalized) as $part) {
            if ('' === $part || '.' === $part) {
                continue;
            }
            if ('..' === $part) {
                throw new \RuntimeException('manifest path escapes provider output: '.$relative);
            }
            $parts[] = $part;
        }
        if ([] === $parts) {
            throw new \RuntimeException('manifest path escapes provider output: '.$relative);
        }

        return implode('/', $parts);
    }

    private static function containmentForm(string $path, bool $normalizeSeparators): string
    {
        if ($normalizeSeparators) {
            return str_replace('\\', '/', $path);
        }

        return $path;
    }

    private static function canonicalRelative(string $root, string $real): string
    {
        $normalize = 'Windows' === PHP_OS_FAMILY;
        $rootNorm = rtrim(self::containmentForm($root, $normalize), '/');
        $realNorm = self::containmentForm($real, $normalize);
        $prefix = $rootNorm.'/';
        $haystack = $realNorm;
        $needle = $prefix;
        if ($normalize) {
            $haystack = strtolower($haystack);
            $needle = strtolower($needle);
        }
        if ('' === $rootNorm || !str_starts_with($haystack, $needle)) {
            throw new \RuntimeException('manifest path escapes provider output: '.$real);
        }

        return substr($realNorm, strlen($needle));
    }

    private static function distinctIdentity(string $canonicalRelative): string
    {
        if ('Windows' === PHP_OS_FAMILY) {
            return strtolower($canonicalRelative);
        }

        return $canonicalRelative;
    }

    private static function readBytes(string $path, string $label): string
    {
        if (!is_readable($path)) {
            throw new \RuntimeException('unable to read manifest file: '.$label);
        }

        $contents = file_get_contents($path);
        if (false === $contents) {
            throw new \RuntimeException('unable to read manifest file: '.$label);
        }

        return $contents;
    }

    private static function gzipEstimate(string $contents, string $label): int
    {
        $gzip = gzencode($contents, 9);
        if (false === $gzip) {
            throw new \RuntimeException('unable to estimate gzip for manifest file: '.$label);
        }

        return strlen($gzip);
    }
}

if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    $outputDir = $argv[1] ?? dirname(__DIR__, 2).'/public/provider';
    try {
        $report = ProviderBundleSizeReport::fromDirectory($outputDir);
        fwrite(STDOUT, ProviderBundleSizeReport::format($outputDir, $report));
    } catch (\RuntimeException $exception) {
        fwrite(STDERR, '[provider-bundle-size] ERROR: '.$exception->getMessage()."\n");
        exit(1);
    }
}

#!/usr/bin/env php
<?php

declare(strict_types=1);

/*
 * Read-only Vite manifest size report for public/provider.
 *
 * Bytes are file sizes on disk. gzip_estimate is gzencode() of those bytes,
 * not a served or transferred size. This report does not rebuild, delete,
 * or compare against a budget.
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

        $manifestPath = $root.'/manifest.json';
        if (!is_file($manifestPath)) {
            throw new \RuntimeException('missing manifest file: manifest.json');
        }

        $decoded = json_decode((string) file_get_contents($manifestPath), true);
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
                foreach ($meta[$field] ?? [] as $extra) {
                    if (!is_string($extra) || '' === $extra) {
                        throw new \RuntimeException('manifest entry has an invalid '.$field.' path: '.$key);
                    }
                    $referenced[] = $extra;
                }
            }

            foreach ($referenced as $relative) {
                $real = self::resolveInside($root, $relative);
                if (preg_match('/\.(js|css)$/i', $relative) && !isset($distinct[$relative])) {
                    $contents = (string) file_get_contents($real);
                    $distinct[$relative] = [
                        'file' => $relative,
                        'bytes' => strlen($contents),
                        'gzip_estimate' => strlen((string) gzencode($contents, 9)),
                    ];
                }
            }

            $entries[] = [
                'key' => $key,
                'file' => $meta['file'],
                'bytes' => filesize(self::resolveInside($root, $meta['file'])) ?: 0,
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

    private static function resolveInside(string $root, string $relative): string
    {
        $normalized = str_replace('\\', '/', $relative);
        if ('' === $normalized || str_starts_with($normalized, '/') || str_contains($normalized, "\0") || preg_match('#(^|/)\.\.(/|$)#', $normalized)) {
            throw new \RuntimeException('manifest path escapes provider output: '.$relative);
        }

        $candidate = $root.'/'.$normalized;
        if (!is_file($candidate)) {
            throw new \RuntimeException('missing manifest file: '.$relative);
        }

        $real = realpath($candidate);
        $prefix = rtrim($root, '/').'/';
        if (false === $real || !str_starts_with($real, $prefix)) {
            throw new \RuntimeException('manifest path escapes provider output: '.$relative);
        }

        return $real;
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

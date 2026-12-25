<?php

declare(strict_types=1);

namespace App\Interfacing\Tests\Unit;

use App\Interfacing\ProviderBundleSizeReport;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2).'/tools/qa/provider_bundle_size_report.php';

final class ProviderBundleSizeReportTest extends TestCase
{
    private ?string $fixtureRoot = null;

    protected function tearDown(): void
    {
        if (null !== $this->fixtureRoot) {
            $this->removeTree($this->fixtureRoot);
            $this->fixtureRoot = null;
        }
    }

    public function testSyntheticManifestReportsDistinctJsAndCssBytes(): void
    {
        $directory = $this->fixture();
        file_put_contents($directory.'/chunks/app.js', 'abc');
        file_put_contents($directory.'/assets/app.css', 'body{}');
        file_put_contents($directory.'/assets/font.woff2', 'font');
        file_put_contents($directory.'/assets/empty.css', '');
        $this->writeManifest($directory, [
            'src/app.ts' => [
                'file' => 'chunks/app.js',
                'isEntry' => true,
                'css' => ['assets/app.css', 'assets/empty.css'],
                'assets' => ['assets/font.woff2'],
            ],
            'src/again.ts' => [
                'file' => 'chunks/app.js',
                'css' => ['assets/app.css'],
            ],
        ]);

        $report = ProviderBundleSizeReport::fromDirectory($directory);

        self::assertSame([
            ['key' => 'src/again.ts', 'file' => 'chunks/app.js', 'bytes' => 3],
            ['key' => 'src/app.ts', 'file' => 'chunks/app.js', 'bytes' => 3],
        ], $report['entries']);
        self::assertSame([
            ['file' => 'assets/app.css', 'bytes' => 6, 'gzip_estimate' => strlen((string) gzencode('body{}', 9))],
            ['file' => 'assets/empty.css', 'bytes' => 0, 'gzip_estimate' => strlen((string) gzencode('', 9))],
            ['file' => 'chunks/app.js', 'bytes' => 3, 'gzip_estimate' => strlen((string) gzencode('abc', 9))],
        ], $report['distinct_js_css']);
        self::assertSame(9, $report['distinct_js_css_bytes']);
        self::assertSame(
            strlen((string) gzencode('body{}', 9)) + strlen((string) gzencode('', 9)) + strlen((string) gzencode('abc', 9)),
            $report['distinct_js_css_gzip_estimate_bytes'],
        );
        self::assertStringContainsString('gzip_estimate is gzencode of the file bytes, not a transferred size', ProviderBundleSizeReport::format($directory, $report));
    }

    public function testAliasPathsCountTheSameFileOnce(): void
    {
        $directory = $this->fixture();
        file_put_contents($directory.'/app.js', 'abc');
        $this->writeManifest($directory, [
            'src/alias.ts' => ['file' => './app.js'],
            'src/app.ts' => ['file' => 'app.js'],
        ]);

        $report = ProviderBundleSizeReport::fromDirectory($directory);

        self::assertSame([
            ['file' => 'app.js', 'bytes' => 3, 'gzip_estimate' => strlen((string) gzencode('abc', 9))],
        ], $report['distinct_js_css']);
        self::assertSame(3, $report['distinct_js_css_bytes']);
        self::assertSame('app.js', $report['entries'][0]['file']);
        self::assertSame('app.js', $report['entries'][1]['file']);
    }

    public function testBackslashSeparatorsResolveInsideTheOutput(): void
    {
        $directory = $this->fixture();
        file_put_contents($directory.'/chunks/app.js', 'abc');
        $this->writeManifest($directory, [
            'src/app.ts' => ['file' => 'chunks\\app.js'],
        ]);

        $report = ProviderBundleSizeReport::fromDirectory($directory);

        self::assertSame('chunks/app.js', $report['entries'][0]['file']);
        self::assertSame(3, $report['distinct_js_css_bytes']);
    }

    public function testResolvedPathPrefixHonorsSeparatorsAndCase(): void
    {
        $root = 'D:\\repo\\public\\provider';
        $inside = 'D:\\repo\\public\\provider\\chunks\\app.js';
        $sibling = 'D:\\repo\\public\\provider-evil\\chunks\\app.js';

        self::assertTrue(ProviderBundleSizeReport::resolvedPathStaysInside($root, $inside, null, true));
        self::assertTrue(ProviderBundleSizeReport::resolvedPathStaysInside('D:/repo/public/provider', $inside, null, true));
        self::assertFalse(ProviderBundleSizeReport::resolvedPathStaysInside($root, $sibling, null, true));
        self::assertTrue(ProviderBundleSizeReport::resolvedPathStaysInside($root, 'D:\\Repo\\Public\\Provider\\chunks\\app.js', true, true));
        self::assertFalse(ProviderBundleSizeReport::resolvedPathStaysInside($root, 'D:\\Repo\\Public\\Provider\\chunks\\app.js', false, true));
    }

    public function testPosixBackslashSiblingSymlinkStaysOutside(): void
    {
        if ('\\' === DIRECTORY_SEPARATOR) {
            self::markTestSkipped('POSIX literal backslash filenames are not available on Windows.');
        }

        $root = sys_get_temp_dir().'/provider-bundle-size-'.bin2hex(random_bytes(8));
        $this->fixtureRoot = $root;
        $output = $root.'/provider';
        if (!mkdir($output, 0777, true)) {
            self::fail('unable to create fixture directory');
        }
        $outside = $root.'/provider\\outside.js';
        if (false === @file_put_contents($outside, 'abc')) {
            self::markTestSkipped('literal backslash filenames are not available');
        }
        $this->linkOrSkip($outside, $output.'/escape.js');
        $this->writeManifest($output, [
            'src/app.ts' => ['file' => 'escape.js'],
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('manifest path escapes provider output: escape.js');
        ProviderBundleSizeReport::fromDirectory($output);
    }

    public function testMissingManifestFileIsAnError(): void
    {
        $directory = $this->fixture();
        $this->writeManifest($directory, [
            'src/app.ts' => ['file' => 'chunks/missing.js'],
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('missing manifest file: chunks/missing.js');
        ProviderBundleSizeReport::fromDirectory($directory);
    }

    public function testPathOutsideProviderOutputIsAnError(): void
    {
        $directory = $this->fixture();
        file_put_contents($this->fixtureRoot.'/outside.js', 'nope');
        $this->writeManifest($directory, [
            'src/app.ts' => ['file' => '../outside.js'],
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('manifest path escapes provider output: ../outside.js');
        ProviderBundleSizeReport::fromDirectory($directory);
    }

    public function testSymlinkOutsideProviderOutputIsAnError(): void
    {
        $directory = $this->fixture();
        $outside = $this->fixtureRoot.'/secret.js';
        file_put_contents($outside, 'secret');
        $this->linkOrSkip($outside, $directory.'/chunks/escape.js');
        $this->writeManifest($directory, [
            'src/app.ts' => ['file' => 'chunks/escape.js'],
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('manifest path escapes provider output: chunks/escape.js');
        ProviderBundleSizeReport::fromDirectory($directory);
    }

    public function testManifestSymlinkOutsideProviderOutputIsAnError(): void
    {
        $directory = $this->fixture();
        $outside = $this->fixtureRoot.'/evil-manifest.json';
        file_put_contents($outside, '{"src/app.ts":{"file":"app.js"}}');
        file_put_contents($directory.'/app.js', 'abc');
        $this->linkOrSkip($outside, $directory.'/manifest.json');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('manifest path escapes provider output: manifest.json');
        ProviderBundleSizeReport::fromDirectory($directory);
    }

    public function testCssAndAssetsListsMustBeArrays(): void
    {
        $directory = $this->fixture();
        file_put_contents($directory.'/chunks/app.js', 'abc');
        $this->writeManifest($directory, [
            'src/app.ts' => ['file' => 'chunks/app.js', 'css' => 'assets/app.css'],
        ]);

        try {
            ProviderBundleSizeReport::fromDirectory($directory);
            self::fail('A string css list was accepted.');
        } catch (\RuntimeException $exception) {
            self::assertSame('manifest entry has an invalid css list: src/app.ts', $exception->getMessage());
        }

        $this->writeManifest($directory, [
            'src/app.ts' => ['file' => 'chunks/app.js', 'assets' => 'assets/font.woff2'],
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('manifest entry has an invalid assets list: src/app.ts');
        ProviderBundleSizeReport::fromDirectory($directory);
    }

    public function testUnreadableManifestFileIsAnError(): void
    {
        $directory = $this->fixture();
        $path = $directory.'/chunks/app.js';
        file_put_contents($path, 'abc');
        if (\function_exists('posix_geteuid') && 0 === posix_geteuid()) {
            self::markTestSkipped('root can read a mode 000 file');
        }
        chmod($path, 0000);
        clearstatcache(true, $path);
        if (is_readable($path)) {
            self::markTestSkipped('mode 000 file remains readable');
        }
        $this->writeManifest($directory, [
            'src/app.ts' => ['file' => 'chunks/app.js'],
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('unable to read manifest file: chunks/app.js');
        ProviderBundleSizeReport::fromDirectory($directory);
    }

    private function linkOrSkip(string $target, string $link): void
    {
        if (!@symlink($target, $link)) {
            self::markTestSkipped('symlink() is not available');
        }
    }

    private function fixture(): string
    {
        $root = sys_get_temp_dir().'/provider-bundle-size-'.bin2hex(random_bytes(8));
        $this->fixtureRoot = $root;
        $output = $root.'/output';
        if (!mkdir($output.'/chunks', 0777, true) || !mkdir($output.'/assets', 0777, true)) {
            self::fail('unable to create fixture directory');
        }

        return $output;
    }

    /** @param array<string, array<string, mixed>> $manifest */
    private function writeManifest(string $directory, array $manifest): void
    {
        file_put_contents($directory.'/manifest.json', json_encode($manifest, JSON_THROW_ON_ERROR));
    }

    private function removeTree(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($items as $item) {
            $path = $item->getPathname();
            if (is_link($path)) {
                unlink($path);
                continue;
            }
            if (is_file($path)) {
                chmod($path, 0777);
                unlink($path);
                continue;
            }
            rmdir($path);
        }
        rmdir($directory);
    }
}

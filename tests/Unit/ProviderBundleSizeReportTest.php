<?php

declare(strict_types=1);

namespace App\Interfacing\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ProviderBundleSizeReport;

require_once dirname(__DIR__, 2).'/tools/qa/provider_bundle_size_report.php';

final class ProviderBundleSizeReportTest extends TestCase
{
    public function testSyntheticManifestReportsDistinctJsAndCssBytes(): void
    {
        $directory = $this->fixture();
        file_put_contents($directory.'/chunks/app.js', 'abc');
        file_put_contents($directory.'/assets/app.css', 'body{}');
        file_put_contents($directory.'/assets/font.woff2', 'font');
        $this->writeManifest($directory, [
            'src/app.ts' => [
                'file' => 'chunks/app.js',
                'isEntry' => true,
                'css' => ['assets/app.css'],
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
            ['file' => 'chunks/app.js', 'bytes' => 3, 'gzip_estimate' => strlen((string) gzencode('abc', 9))],
        ], $report['distinct_js_css']);
        self::assertSame(9, $report['distinct_js_css_bytes']);
        self::assertSame(
            strlen((string) gzencode('body{}', 9)) + strlen((string) gzencode('abc', 9)),
            $report['distinct_js_css_gzip_estimate_bytes'],
        );
        self::assertStringContainsString('gzip_estimate is gzencode of the file bytes, not a transferred size', ProviderBundleSizeReport::format($directory, $report));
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
        file_put_contents(dirname($directory).'/outside.js', 'nope');
        $this->writeManifest($directory, [
            'src/app.ts' => ['file' => '../outside.js'],
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('manifest path escapes provider output: ../outside.js');
        ProviderBundleSizeReport::fromDirectory($directory);
    }

    private function fixture(): string
    {
        $directory = sys_get_temp_dir().'/provider-bundle-size-'.bin2hex(random_bytes(4));
        mkdir($directory.'/chunks', 0777, true);
        mkdir($directory.'/assets', 0777, true);

        return $directory;
    }

    /** @param array<string, array<string, mixed>> $manifest */
    private function writeManifest(string $directory, array $manifest): void
    {
        file_put_contents($directory.'/manifest.json', json_encode($manifest, JSON_THROW_ON_ERROR));
    }
}

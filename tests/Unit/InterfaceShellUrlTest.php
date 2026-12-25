<?php

declare(strict_types=1);

namespace App\Interfacing\Tests\Unit;

use App\Interfacing\Contract\View\InterfaceShellFooterLink;
use App\Interfacing\Contract\View\InterfaceShellNavItem;
use PHPUnit\Framework\TestCase;

final class InterfaceShellUrlTest extends TestCase
{
    public function testSafeTargetsRemainAvailable(): void
    {
        foreach (['/', '/catalog/', '#top', '?page=2', 'https://example.invalid/', 'http://localhost/', 'mailto:test@example.invalid', 'tel:+1234567890'] as $url) {
            self::assertSame($url, (new InterfaceShellFooterLink('Fixture', $url))->url());
            self::assertSame($url, (new InterfaceShellNavItem('fixture', 'Fixture', $url, 'tool'))->url());
        }
    }

    public function testUnsafeTargetsAreRejectedByBothContracts(): void
    {
        foreach (['', ' ', 'javascript:alert(1)', 'data:text/html,example', 'vbscript:example', '//example.invalid/path', '/\\example.invalid/path', "java\tscript:example", "/\npath", " \x00/path", 'https://'] as $url) {
            foreach ([
                static fn () => new InterfaceShellFooterLink('Fixture', $url),
                static fn () => new InterfaceShellNavItem('fixture', 'Fixture', $url, 'tool'),
            ] as $make) {
                try {
                    $make();
                    self::fail('Unsafe target accepted: '.json_encode($url));
                } catch (\InvalidArgumentException) {
                    self::assertTrue(true);
                }
            }
        }
    }

    public function testFooterKeepsTheTrimmedUrl(): void
    {
        self::assertSame('/catalog/', (new InterfaceShellFooterLink('Fixture', ' /catalog/ '))->url());
        self::assertSame('/catalog/', (new InterfaceShellNavItem('fixture', 'Fixture', ' /catalog/ ', 'tool'))->url());
    }
}

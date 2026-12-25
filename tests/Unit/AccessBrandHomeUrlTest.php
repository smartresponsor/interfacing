<?php

declare(strict_types=1);

namespace App\Interfacing\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class AccessBrandHomeUrlTest extends TestCase
{
    public function testPublicAccessAndDomainBrandsUseCanonicalHome(): void
    {
        foreach ([
            'templates/access/base.html.twig',
            'templates/domain/base.html.twig',
        ] as $relativePath) {
            $source = file_get_contents(dirname(__DIR__, 2).'/'.$relativePath);
            self::assertIsString($source, $relativePath);
            self::assertStringContainsString(
                'href="{{ pageBrandHref|default(\'/\') }}" class="interfacing-access-brand"',
                $source,
                $relativePath,
            );
            self::assertStringNotContainsString('href="/interfacing"', $source, $relativePath);
        }
    }
}

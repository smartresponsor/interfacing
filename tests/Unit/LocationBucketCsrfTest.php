<?php

declare(strict_types=1);

namespace App\Interfacing\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

final class LocationBucketCsrfTest extends TestCase
{
    public function testTokenIsGeneratedOnlyForExplicitCanonicalLocalPostTarget(): void
    {
        $loader = new FilesystemLoader(dirname(__DIR__, 2).'/templates');
        $twig = new Environment($loader, ['autoescape' => 'html', 'cache' => false]);
        $issued = [];
        $twig->addFunction(new TwigFunction('interface_style_provider', static fn (string $key): array => [
            'key' => $key,
            'location_class' => 'fixture',
        ]));
        $twig->addFunction(new TwigFunction('csrf_token', static function (string $id) use (&$issued): string {
            $issued[] = $id;

            return 'fixture-token';
        }));

        foreach ([
            ['/access/signout', 'POST', ['csrf_token_id' => 'access.signout'], true],
            ['/access/switch', 'POST', ['csrf_token_id' => 'access.switch'], true],
            ['/access/signout', 'POST', [], false],
            ['/access/signout', 'GET', ['csrf_token_id' => 'access.signout'], false],
            ['//outside.invalid/form', 'POST', ['csrf_token_id' => 'access.signout'], false],
            ['/\\outside.invalid/form', 'POST', ['csrf_token_id' => 'access.signout'], false],
            ["/\t/outside.invalid/form", 'POST', ['csrf_token_id' => 'access.signout'], false],
            ['https://outside.invalid/form', 'POST', ['csrf_token_id' => 'access.signout'], false],
        ] as [$target, $method, $metadata, $expected]) {
            $html = $twig->render('shell/partial/location_bucket.html.twig', [
                'locationItems' => [[
                    'type' => 'link',
                    'label' => 'Fixture',
                    'href' => $target,
                    'method' => $method,
                    'metadata' => $metadata,
                ]],
                'interfaceStyleProvider' => ['key' => 'fixture', 'location_class' => 'fixture'],
            ]);
            self::assertSame($expected, str_contains($html, 'name="_token"'));
        }

        self::assertSame(['access.signout', 'access.switch'], $issued);
    }
}

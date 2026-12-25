<?php

declare(strict_types=1);

namespace App\Interfacing\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

final class AccessBrandHomeUrlTest extends TestCase
{
    public function testGuestAdaptersRenderCanonicalHomeBrand(): void
    {
        foreach ([
            '@Interfacing/access/base.html.twig',
            '@Interfacing/domain/base.html.twig',
        ] as $template) {
            $href = $this->renderedBrandHref($template, []);

            self::assertSame('/', $href, $template);
        }
    }

    public function testGuestAdaptersRenderVendorPageBrandFromShellContract(): void
    {
        foreach ([
            '@Interfacing/access/base.html.twig',
            '@Interfacing/domain/base.html.twig',
        ] as $template) {
            $href = $this->renderedBrandHref($template, [
                '_view' => ['operation' => 'page', 'resourcePath' => 'vendor'],
            ]);

            self::assertSame('/vendor/page', $href, $template);
        }
    }

    /** @param array<string, mixed> $context */
    private function renderedBrandHref(string $template, array $context): string
    {
        $loader = new FilesystemLoader();
        $loader->addPath(dirname(__DIR__, 2).'/templates', 'Interfacing');
        $twig = new Environment($loader, ['autoescape' => 'html', 'cache' => false]);
        $twig->addFunction(new TwigFunction('interface_locations', static fn (): array => []));
        $twig->addFunction(new TwigFunction('interface_style_provider', static fn (string $key): array => [
            'key' => $key,
            'body_class' => 'fixture-body',
            'stylesheet' => '',
        ]));
        $twig->addFunction(new TwigFunction('interface_location', static fn (string $name): string => ''));
        $twig->addFunction(new TwigFunction('asset', static fn (string $path): string => '/assets/'.$path));

        $request = Request::create('/access/signin', 'GET');
        $app = new class($request) {
            public function __construct(public Request $request)
            {
            }

            public ?object $user = null;

            /** @var array<string, list<string>> */
            public array $flashes = [];
        };
        $html = $twig->render($template, $context + [
            'app' => $app,
            'shell' => [
                'guestSurface' => true,
                'shellCompact' => true,
                'locations' => [],
                'navigation' => ['locations' => [], 'active' => []],
                'quickMenuGroup' => [],
                'rightPanelGroup' => [],
            ],
        ]);

        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $nodes = (new \DOMXPath($document))->query('//*[@data-interfacing-access-brand]');
        self::assertNotFalse($nodes);
        self::assertSame(1, $nodes->length, $template);
        $node = $nodes->item(0);
        self::assertInstanceOf(\DOMElement::class, $node);

        return $node->getAttribute('href');
    }
}

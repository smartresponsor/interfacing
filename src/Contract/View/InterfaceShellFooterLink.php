<?php

declare(strict_types=1);

namespace App\Interfacing\Contract\View;

final class InterfaceShellFooterLink implements InterfaceShellFooterLinkInterface
{
    private readonly string $url;

    public function __construct(
        private readonly string $title,
        string $url,
    ) {
        if (1 === preg_match('/[\x00-\x1F\x7F]/', $url) || str_contains($url, '\\')) {
            throw new \InvalidArgumentException('Shell URL contains control characters or a backslash.');
        }
        $url = trim($url);
        if ('' === $url || str_starts_with($url, '//')) {
            throw new \InvalidArgumentException('Shell URL must be non-empty and must not be protocol-relative.');
        }
        $scheme = parse_url($url, PHP_URL_SCHEME);
        if (false === $scheme || (null !== $scheme && !in_array(strtolower($scheme), ['http', 'https', 'mailto', 'tel'], true))) {
            throw new \InvalidArgumentException('Shell URL uses an unsupported scheme or malformed URL.');
        }
        $this->url = $url;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function url(): string
    {
        return $this->url;
    }
}

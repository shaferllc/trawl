<?php

namespace App\Services;

use App\Support\SafeHttp;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\DomCrawler\Crawler;

class LinkService
{
    /**
     * Fetch a URL and return all anchors split into internal and external,
     * with relative URLs resolved to absolute against the page's host. Links
     * are de-duplicated by resolved href and counts are reported.
     *
     * @return array{url: string, internal: list<array{href: string, text: string}>, external: list<array{href: string, text: string}>, counts: array{internal: int, external: int, total: int}}
     */
    public function links(string $url): array
    {
        $response = SafeHttp::get($url);

        if (! $response->successful()) {
            throw new RuntimeException("Upstream returned HTTP {$response->status()} for {$url}");
        }

        $effective = (string) $response->effectiveUri();
        $crawler = new Crawler($response->body(), $effective);
        $host = (string) parse_url($effective, PHP_URL_HOST);

        $internal = [];
        $external = [];
        $seen = [];

        $crawler->filter('a[href]')->each(function (Crawler $node) use (&$internal, &$external, &$seen, $effective, $host): void {
            $href = trim((string) $node->attr('href'));

            if ($href === '' || Str::startsWith($href, ['#', 'mailto:', 'tel:', 'javascript:', 'data:'])) {
                return;
            }

            $absolute = $this->absolute($href, $effective);

            if (! Str::startsWith($absolute, ['http://', 'https://']) || isset($seen[$absolute])) {
                return;
            }

            $seen[$absolute] = true;
            $entry = ['href' => $absolute, 'text' => trim($node->text(''))];

            if (parse_url($absolute, PHP_URL_HOST) === $host) {
                $internal[] = $entry;
            } else {
                $external[] = $entry;
            }
        });

        return [
            'url' => $effective,
            'internal' => $internal,
            'external' => $external,
            'counts' => [
                'internal' => count($internal),
                'external' => count($external),
                'total' => count($internal) + count($external),
            ],
        ];
    }

    private function absolute(string $href, string $baseUrl): string
    {
        if (Str::startsWith($href, ['http://', 'https://'])) {
            return $href;
        }

        $parts = parse_url($baseUrl);
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? '';
        $origin = "{$scheme}://{$host}";

        if (Str::startsWith($href, '//')) {
            return "{$scheme}:{$href}";
        }

        if (Str::startsWith($href, '/')) {
            return $origin.$href;
        }

        // Relative to the current path's directory.
        $path = $parts['path'] ?? '/';
        $dir = Str::endsWith($path, '/') ? $path : Str::beforeLast($path, '/').'/';

        return $origin.$dir.$href;
    }
}

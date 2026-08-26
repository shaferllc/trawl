<?php

namespace App\Services;

use App\Support\SafeHttp;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\DomCrawler\Crawler;

class ImageService
{
    /**
     * Fetch a URL and return every image referenced on the page: all <img>
     * sources (with alt text) plus the og:image, resolved to absolute URLs,
     * de-duplicated, with a count.
     *
     * @return array{url: string, images: list<array{src: string, alt: ?string}>, count: int}
     */
    public function images(string $url): array
    {
        $response = SafeHttp::get($url);

        if (! $response->successful()) {
            throw new RuntimeException("Upstream returned HTTP {$response->status()} for {$url}");
        }

        $effective = (string) $response->effectiveUri();
        $crawler = new Crawler($response->body(), $effective);

        $images = [];
        $seen = [];

        $crawler->filter('img[src]')->each(function (Crawler $node) use (&$images, &$seen, $effective): void {
            $src = trim((string) $node->attr('src'));
            if ($src === '' || Str::startsWith($src, 'data:')) {
                return;
            }

            $absolute = $this->absolute($src, $effective);
            if (! Str::startsWith($absolute, ['http://', 'https://']) || isset($seen[$absolute])) {
                return;
            }

            $seen[$absolute] = true;
            $alt = trim((string) $node->attr('alt'));
            $images[] = ['src' => $absolute, 'alt' => $alt !== '' ? $alt : null];
        });

        $og = $this->metaProperty($crawler, 'og:image');
        if ($og) {
            $absolute = $this->absolute($og, $effective);
            if (Str::startsWith($absolute, ['http://', 'https://']) && ! isset($seen[$absolute])) {
                $seen[$absolute] = true;
                $images[] = ['src' => $absolute, 'alt' => 'og:image'];
            }
        }

        return [
            'url' => $effective,
            'images' => $images,
            'count' => count($images),
        ];
    }

    private function metaProperty(Crawler $crawler, string $property): ?string
    {
        $node = $crawler->filter("meta[property=\"{$property}\"]");

        return $node->count() > 0 ? ($node->first()->attr('content') ?: null) : null;
    }

    private function absolute(string $href, string $baseUrl): string
    {
        if (Str::startsWith($href, ['http://', 'https://', 'data:'])) {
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

        $path = $parts['path'] ?? '/';
        $dir = Str::endsWith($path, '/') ? $path : Str::beforeLast($path, '/').'/';

        return $origin.$dir.$href;
    }
}

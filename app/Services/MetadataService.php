<?php

namespace App\Services;

use App\Support\SafeHttp;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\DomCrawler\Crawler;

class MetadataService
{
    /**
     * Fetch a URL and return structured SEO / metadata: title, description,
     * canonical, language, robots directives, Open Graph & Twitter Card tags,
     * favicons, charset and an outline of h1-h3 headings.
     *
     * @return array{url: string, title: ?string, description: ?string, canonical: ?string, lang: ?string, charset: ?string, robots: ?string, open_graph: array<string, string>, twitter: array<string, string>, favicons: list<array{rel: string, href: string}>, headings: list<array{level: string, text: string}>}
     */
    public function metadata(string $url): array
    {
        $response = SafeHttp::get($url);

        if (! $response->successful()) {
            throw new RuntimeException("Upstream returned HTTP {$response->status()} for {$url}");
        }

        $effective = (string) $response->effectiveUri();
        $crawler = new Crawler($response->body(), $effective);

        return [
            'url' => $effective,
            'title' => $this->firstText($crawler, 'head title'),
            'description' => $this->metaContent($crawler, 'description'),
            'canonical' => $this->linkHref($crawler, 'canonical', $effective),
            'lang' => $this->lang($crawler),
            'charset' => $this->charset($crawler, $response->body()),
            'robots' => $this->metaContent($crawler, 'robots'),
            'open_graph' => $this->metaPrefixed($crawler, 'og:'),
            'twitter' => $this->metaPrefixed($crawler, 'twitter:'),
            'favicons' => $this->favicons($crawler, $effective),
            'headings' => $this->headings($crawler),
        ];
    }

    private function lang(Crawler $crawler): ?string
    {
        $node = $crawler->filter('html');

        return $node->count() > 0 ? ($node->first()->attr('lang') ?: null) : null;
    }

    private function charset(Crawler $crawler, string $html): ?string
    {
        $node = $crawler->filter('meta[charset]');

        if ($node->count() > 0 && $charset = $node->first()->attr('charset')) {
            return Str::lower($charset);
        }

        if (preg_match('/charset=["\']?([a-z0-9-]+)/i', $html, $m)) {
            return Str::lower($m[1]);
        }

        return null;
    }

    /**
     * Collect all meta tags whose name or property starts with the prefix,
     * keyed by the suffix (e.g. og:title => "title").
     *
     * @return array<string, string>
     */
    private function metaPrefixed(Crawler $crawler, string $prefix): array
    {
        $tags = [];

        $crawler->filter('meta[property], meta[name]')->each(function (Crawler $node) use (&$tags, $prefix): void {
            $key = $node->attr('property') ?? $node->attr('name');
            $content = $node->attr('content');

            if ($key === null || $content === null || ! Str::startsWith(Str::lower($key), $prefix)) {
                return;
            }

            $short = Str::after(Str::lower($key), $prefix);
            if ($short !== '' && ! isset($tags[$short])) {
                $tags[$short] = $content;
            }
        });

        return $tags;
    }

    /**
     * @return list<array{rel: string, href: string}>
     */
    private function favicons(Crawler $crawler, string $baseUrl): array
    {
        $favicons = [];
        $seen = [];

        $crawler->filter('link[rel*="icon"]')->each(function (Crawler $node) use (&$favicons, &$seen, $baseUrl): void {
            $href = $node->attr('href');
            $rel = $node->attr('rel');

            if (! $href || ! $rel) {
                return;
            }

            $url = $this->absolute($href, $baseUrl);
            if (! isset($seen[$url])) {
                $seen[$url] = true;
                $favicons[] = ['rel' => $rel, 'href' => $url];
            }
        });

        return $favicons;
    }

    /**
     * @return list<array{level: string, text: string}>
     */
    private function headings(Crawler $crawler): array
    {
        $headings = [];

        $crawler->filter('h1, h2, h3')->each(function (Crawler $node) use (&$headings): void {
            $text = trim($node->text(''));
            if ($text !== '') {
                $headings[] = ['level' => Str::lower($node->nodeName()), 'text' => $text];
            }
        });

        return $headings;
    }

    private function linkHref(Crawler $crawler, string $rel, string $baseUrl): ?string
    {
        $node = $crawler->filter("link[rel=\"{$rel}\"]");

        if ($node->count() === 0) {
            return null;
        }

        $href = $node->first()->attr('href');

        return $href ? $this->absolute($href, $baseUrl) : null;
    }

    private function absolute(string $href, string $baseUrl): string
    {
        if (Str::startsWith($href, ['http://', 'https://', 'data:'])) {
            return $href;
        }

        $parts = parse_url($baseUrl);
        $origin = ($parts['scheme'] ?? 'https').'://'.($parts['host'] ?? '');

        if (Str::startsWith($href, '//')) {
            return ($parts['scheme'] ?? 'https').':'.$href;
        }

        return $origin.'/'.ltrim($href, '/');
    }

    private function firstText(Crawler $crawler, string $selector): ?string
    {
        $node = $crawler->filter($selector);

        return $node->count() > 0 ? trim($node->first()->text('')) ?: null : null;
    }

    private function metaContent(Crawler $crawler, string $name): ?string
    {
        $node = $crawler->filter("meta[name=\"{$name}\"]");

        return $node->count() > 0 ? ($node->first()->attr('content') ?: null) : null;
    }
}

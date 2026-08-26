<?php

namespace App\Services;

use App\Support\SafeHttp;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\DomCrawler\Crawler;

class BrandService
{
    /**
     * Build a full brand profile for a domain by fetching its homepage and
     * extracting logos, colours, fonts, description and social links.
     *
     * @return array{domain: string, name: ?string, description: ?string, logos: list<array{type: string, url: string}>, colors: list<string>, fonts: list<string>, socials: array<string, string>, theme_color: ?string}
     */
    public function profile(string $domain): array
    {
        $domain = $this->normalizeDomain($domain);
        $base = "https://{$domain}";

        $response = SafeHttp::get($base);

        if (! $response->successful()) {
            throw new RuntimeException("Could not reach https://{$domain} (HTTP {$response->status()})");
        }

        $effective = (string) $response->effectiveUri();
        $crawler = new Crawler($response->body(), $effective);

        return [
            'domain' => $domain,
            'name' => $this->name($crawler, $domain),
            'description' => $this->description($crawler),
            'logos' => $this->logos($crawler, $effective, $domain),
            'colors' => $this->colors($crawler, $response->body()),
            'fonts' => $this->fonts($crawler, $response->body()),
            'socials' => $this->socials($crawler),
            'theme_color' => $this->metaContent($crawler, 'theme-color'),
        ];
    }

    /**
     * Accepts a bare domain, a URL, or an email address and returns the host.
     */
    public function normalizeDomain(string $input): string
    {
        $input = trim(Str::lower($input));

        if (Str::contains($input, '@')) {
            $input = Str::after($input, '@');
        }

        if (Str::contains($input, '//')) {
            $input = (string) parse_url($input, PHP_URL_HOST);
        }

        $input = Str::of($input)->after('://')->before('/')->toString();

        return Str::startsWith($input, 'www.') ? Str::after($input, 'www.') : $input;
    }

    private function name(Crawler $crawler, string $domain): ?string
    {
        return $this->metaProperty($crawler, 'og:site_name')
            ?? $this->metaProperty($crawler, 'og:title')
            ?? $this->title($crawler)
            ?? Str::headline(Str::before($domain, '.'));
    }

    private function description(Crawler $crawler): ?string
    {
        return $this->metaContent($crawler, 'description')
            ?? $this->metaProperty($crawler, 'og:description');
    }

    /**
     * @return list<array{type: string, url: string}>
     */
    private function logos(Crawler $crawler, string $baseUrl, string $domain): array
    {
        $logos = [];

        $rels = [
            'apple-touch-icon' => 'apple-touch-icon',
            'icon' => 'favicon',
            'shortcut icon' => 'favicon',
            'mask-icon' => 'mask-icon',
        ];

        foreach ($rels as $rel => $type) {
            $crawler->filter("link[rel=\"{$rel}\"]")->each(function (Crawler $node) use (&$logos, $baseUrl, $type): void {
                $href = $node->attr('href');
                if ($href) {
                    $logos[] = ['type' => $type, 'url' => $this->absolute($href, $baseUrl)];
                }
            });
        }

        if ($og = $this->metaProperty($crawler, 'og:image')) {
            $logos[] = ['type' => 'og:image', 'url' => $this->absolute($og, $baseUrl)];
        }

        // Always offer the well-known favicon and a Google fallback.
        $logos[] = ['type' => 'favicon', 'url' => "https://{$domain}/favicon.ico"];
        $logos[] = ['type' => 'fallback', 'url' => "https://www.google.com/s2/favicons?domain={$domain}&sz=128"];

        return $this->uniqueByUrl($logos);
    }

    /**
     * Pull hex colours from the theme-color meta and inline styles, ranked by
     * frequency. Best-effort: we don't render CSS, we sample what's in the HTML.
     *
     * @return list<string>
     */
    private function colors(Crawler $crawler, string $html): array
    {
        $colors = [];

        if ($theme = $this->metaContent($crawler, 'theme-color')) {
            $colors[] = Str::lower($theme);
        }

        preg_match_all('/#([0-9a-fA-F]{6}|[0-9a-fA-F]{3})\b/', $html, $matches);

        $counts = [];
        foreach ($matches[0] as $hex) {
            $hex = Str::lower($hex);
            $counts[$hex] = ($counts[$hex] ?? 0) + 1;
        }
        arsort($counts);

        foreach (array_keys($counts) as $hex) {
            // Skip near-white / near-black noise so we surface real brand colours.
            if (in_array($hex, ['#fff', '#ffffff', '#000', '#000000'], true)) {
                continue;
            }
            $colors[] = $hex;
        }

        return array_values(array_unique(array_slice($colors, 0, 6)));
    }

    /**
     * @return list<string>
     */
    private function fonts(Crawler $crawler, string $html): array
    {
        $fonts = [];

        // Google Fonts links are the most reliable signal.
        $crawler->filter('link[href*="fonts.googleapis.com"]')->each(function (Crawler $node) use (&$fonts): void {
            $href = (string) $node->attr('href');
            if (preg_match_all('/family=([^&:]+)/', $href, $m)) {
                foreach ($m[1] as $family) {
                    $fonts[] = Str::replace('+', ' ', urldecode($family));
                }
            }
        });

        if (preg_match_all('/font-family:\s*([^;"\'}]+)/i', $html, $m)) {
            foreach ($m[1] as $stack) {
                $first = trim(explode(',', $stack)[0], " \t\n\r\0\x0B\"'");
                if ($first !== '' && ! Str::startsWith($first, ['var(', '-'])) {
                    $fonts[] = $first;
                }
            }
        }

        return array_values(array_unique(array_slice($fonts, 0, 5)));
    }

    /**
     * @return array<string, string>
     */
    private function socials(Crawler $crawler): array
    {
        $patterns = [
            'twitter' => ['twitter.com', 'x.com'],
            'linkedin' => ['linkedin.com'],
            'facebook' => ['facebook.com'],
            'instagram' => ['instagram.com'],
            'youtube' => ['youtube.com', 'youtu.be'],
            'github' => ['github.com'],
            'tiktok' => ['tiktok.com'],
        ];

        $socials = [];

        $crawler->filter('a[href]')->each(function (Crawler $node) use (&$socials, $patterns): void {
            $href = (string) $node->attr('href');
            foreach ($patterns as $network => $hosts) {
                if (isset($socials[$network])) {
                    continue;
                }
                foreach ($hosts as $host) {
                    if (Str::contains($href, $host)) {
                        $socials[$network] = $href;
                        break;
                    }
                }
            }
        });

        return $socials;
    }

    /**
     * @param  list<array{type: string, url: string}>  $logos
     * @return list<array{type: string, url: string}>
     */
    private function uniqueByUrl(array $logos): array
    {
        $seen = [];
        $out = [];
        foreach ($logos as $logo) {
            if (! isset($seen[$logo['url']])) {
                $seen[$logo['url']] = true;
                $out[] = $logo;
            }
        }

        return $out;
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

    private function title(Crawler $crawler): ?string
    {
        $node = $crawler->filter('head title');

        return $node->count() > 0 ? trim($node->first()->text('')) ?: null : null;
    }

    private function metaContent(Crawler $crawler, string $name): ?string
    {
        $node = $crawler->filter("meta[name=\"{$name}\"]");

        return $node->count() > 0 ? ($node->first()->attr('content') ?: null) : null;
    }

    private function metaProperty(Crawler $crawler, string $property): ?string
    {
        $node = $crawler->filter("meta[property=\"{$property}\"]");

        return $node->count() > 0 ? ($node->first()->attr('content') ?: null) : null;
    }
}

<?php

namespace App\Services;

use App\Support\SafeHttp;
use Illuminate\Support\Str;

class SitemapService
{
    /**
     * The maximum number of URLs returned in a single response.
     */
    public const MAX_URLS = 1000;

    /**
     * The maximum number of child sitemaps fetched from a sitemap index.
     */
    public const MAX_CHILDREN = 5;

    public function __construct(private readonly BrandService $brands) {}

    /**
     * Discover and parse a domain's sitemap(s): read robots.txt for Sitemap:
     * lines, fall back to /sitemap.xml, follow sitemap-index files (up to a few
     * children) and return the collected URLs, capped at MAX_URLS.
     *
     * @return array{domain: string, sitemaps: list<string>, urls: list<string>, total: int, truncated: bool}
     */
    public function sitemap(string $input): array
    {
        $domain = $this->brands->normalizeDomain($input);
        $base = "https://{$domain}";

        $sitemaps = $this->discover($base);

        $urls = [];
        $seen = [];

        foreach ($sitemaps as $sitemapUrl) {
            if (count($urls) >= self::MAX_URLS) {
                break;
            }
            $this->collect($sitemapUrl, $urls, $seen, 0);
        }

        $total = count($urls);
        $truncated = $total > self::MAX_URLS;

        return [
            'domain' => $domain,
            'sitemaps' => array_values(array_unique($sitemaps)),
            'urls' => array_slice($urls, 0, self::MAX_URLS),
            'total' => min($total, self::MAX_URLS),
            'truncated' => $truncated,
        ];
    }

    /**
     * Find candidate sitemap URLs from robots.txt, always also trying the
     * conventional /sitemap.xml location.
     *
     * @return list<string>
     */
    private function discover(string $base): array
    {
        $sitemaps = [];

        $robots = $this->fetch("{$base}/robots.txt");
        if ($robots !== null) {
            foreach (preg_split('/\r\n|\r|\n/', $robots) ?: [] as $line) {
                if (preg_match('/^\s*Sitemap:\s*(\S+)/i', $line, $m)) {
                    $sitemaps[] = trim($m[1]);
                }
            }
        }

        $sitemaps[] = "{$base}/sitemap.xml";

        return array_values(array_unique($sitemaps));
    }

    /**
     * Fetch and parse a sitemap. If it is a sitemap index, recurse into up to
     * MAX_CHILDREN child sitemaps; otherwise collect its <loc> URLs.
     *
     * @param  list<string>  $urls
     * @param  array<string, bool>  $seen
     */
    private function collect(string $sitemapUrl, array &$urls, array &$seen, int $depth): void
    {
        if (count($urls) >= self::MAX_URLS) {
            return;
        }

        $body = $this->fetch($sitemapUrl);
        if ($body === null) {
            return;
        }

        $xml = @simplexml_load_string($body);
        if ($xml === false) {
            return;
        }

        $name = $xml->getName();

        if ($name === 'sitemapindex' && $depth === 0) {
            $children = 0;
            foreach ($xml->sitemap as $child) {
                $loc = trim((string) $child->loc);
                if ($loc === '') {
                    continue;
                }
                $this->collect($loc, $urls, $seen, $depth + 1);
                if (++$children >= self::MAX_CHILDREN || count($urls) >= self::MAX_URLS) {
                    break;
                }
            }

            return;
        }

        foreach ($xml->url as $entry) {
            $loc = trim((string) $entry->loc);
            if ($loc !== '' && ! isset($seen[$loc])) {
                $seen[$loc] = true;
                $urls[] = $loc;
                if (count($urls) >= self::MAX_URLS) {
                    return;
                }
            }
        }
    }

    /**
     * Fetch a URL, returning the body on success or null on any failure.
     */
    private function fetch(string $url): ?string
    {
        try {
            $response = SafeHttp::get($url);
        } catch (\Throwable) {
            return null;
        }

        if (! $response->successful() || Str::of($response->body())->trim()->isEmpty()) {
            return null;
        }

        return $response->body();
    }
}

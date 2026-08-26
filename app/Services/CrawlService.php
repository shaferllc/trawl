<?php

namespace App\Services;

use App\Support\SafeHttp;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\DomCrawler\Crawler;

class CrawlService
{
    /**
     * The hard ceiling on pages crawled regardless of the requested maxPages.
     */
    public const MAX_PAGES = 25;

    /**
     * The default number of pages crawled when none is requested.
     */
    public const DEFAULT_PAGES = 10;

    /**
     * The maximum link depth from the root.
     */
    public const MAX_DEPTH = 2;

    /**
     * The wall-clock budget for a single crawl, in seconds.
     */
    public const TIME_BUDGET = 25;

    public function __construct(private readonly ScrapeService $scraper) {}

    /**
     * Breadth-first crawl of a site starting at the root URL, restricted to the
     * same host, returning each visited page scraped to markdown.
     *
     * @return array{root: string, pages: list<array{url: string, title: ?string, markdown: string}>, count: int}
     */
    public function crawl(string $root, int $maxPages = self::DEFAULT_PAGES): array
    {
        $maxPages = max(1, min($maxPages, self::MAX_PAGES));
        $host = (string) parse_url($root, PHP_URL_HOST);
        $deadline = microtime(true) + self::TIME_BUDGET;

        $pages = [];
        $visited = [];
        $queue = [['url' => $root, 'depth' => 0]];

        while ($queue !== [] && count($pages) < $maxPages) {
            if (microtime(true) > $deadline) {
                break;
            }

            $item = array_shift($queue);
            $url = $this->normalize($item['url']);
            $depth = $item['depth'];

            if (isset($visited[$url])) {
                continue;
            }
            $visited[$url] = true;

            try {
                $page = $this->scraper->scrape($url, 'markdown');
            } catch (RuntimeException) {
                continue;
            }

            $pages[] = [
                'url' => $page['url'],
                'title' => $page['title'],
                'markdown' => $page['content'],
            ];

            if ($depth >= self::MAX_DEPTH || count($pages) >= $maxPages) {
                continue;
            }

            foreach ($this->discoverLinks($page['url'], $host) as $link) {
                if (! isset($visited[$this->normalize($link)])) {
                    $queue[] = ['url' => $link, 'depth' => $depth + 1];
                }
            }
        }

        if ($pages === []) {
            throw new RuntimeException("Could not crawl any pages from {$root}.");
        }

        return [
            'root' => $root,
            'pages' => $pages,
            'count' => count($pages),
        ];
    }

    /**
     * Fetch a page and return same-host links found on it, absolute and deduped.
     *
     * @return list<string>
     */
    private function discoverLinks(string $url, string $host): array
    {
        try {
            $response = SafeHttp::get($url);
        } catch (\Throwable) {
            return [];
        }

        if (! $response->successful()) {
            return [];
        }

        $effective = (string) $response->effectiveUri();
        $crawler = new Crawler($response->body(), $effective);

        $links = [];
        $seen = [];

        $crawler->filter('a[href]')->each(function (Crawler $node) use (&$links, &$seen, $effective, $host): void {
            $href = trim((string) $node->attr('href'));
            if ($href === '' || Str::startsWith($href, ['#', 'mailto:', 'tel:', 'javascript:', 'data:'])) {
                return;
            }

            $absolute = $this->absolute($href, $effective);
            if (! Str::startsWith($absolute, ['http://', 'https://'])) {
                return;
            }

            if (parse_url($absolute, PHP_URL_HOST) !== $host) {
                return;
            }

            $key = $this->normalize($absolute);
            if (! isset($seen[$key])) {
                $seen[$key] = true;
                $links[] = $absolute;
            }
        });

        return $links;
    }

    /**
     * Normalise a URL for the visited set: drop fragment and trailing slash.
     */
    private function normalize(string $url): string
    {
        $url = (string) preg_replace('/#.*$/', '', $url);

        return rtrim($url, '/');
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

        $path = $parts['path'] ?? '/';
        $dir = Str::endsWith($path, '/') ? $path : Str::beforeLast($path, '/').'/';

        return $origin.$dir.$href;
    }
}

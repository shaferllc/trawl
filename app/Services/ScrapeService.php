<?php

namespace App\Services;

use App\Support\Fetcher;
use League\HTMLToMarkdown\HtmlConverter;
use Symfony\Component\DomCrawler\Crawler;

class ScrapeService
{
    /**
     * The user agent presented to upstream sites.
     */
    public const USER_AGENT = 'TrawlBot/1.0 (+https://trawl.dev/bot)';

    public function __construct(private readonly Fetcher $fetcher) {}

    /**
     * Fetch a URL and return a denoised representation of the page. Pass
     * $render to evaluate the page in a real browser before scraping.
     *
     * @return array{url: string, title: ?string, description: ?string, format: string, content: string, word_count: int, fetched_status: int, rendered: bool}
     */
    public function scrape(string $url, string $format = 'markdown', bool $render = false): array
    {
        $page = $this->fetcher->fetch($url, $render);

        $crawler = new Crawler($page['html']);

        $title = $this->firstText($crawler, 'head title');
        $description = $this->metaContent($crawler, 'description')
            ?? $this->metaProperty($crawler, 'og:description');

        $content = $format === 'html'
            ? $this->cleanHtml($crawler)
            : $this->toMarkdown($crawler);

        return [
            'url' => $page['url'],
            'title' => $title,
            'description' => $description,
            'format' => $format,
            'content' => $content,
            'word_count' => str_word_count(strip_tags($content)),
            'fetched_status' => $page['status'],
            'rendered' => $page['rendered'],
        ];
    }

    /**
     * Strip non-content nodes and return the cleaned inner HTML of <body>.
     */
    private function cleanHtml(Crawler $crawler): string
    {
        $this->stripNoise($crawler);

        $body = $crawler->filter('body');

        if ($body->count() === 0) {
            return trim($crawler->html());
        }

        return trim($body->html());
    }

    private function toMarkdown(Crawler $crawler): string
    {
        $converter = new HtmlConverter([
            'strip_tags' => true,
            'remove_nodes' => 'script style noscript iframe svg form',
            'hard_break' => true,
        ]);

        $markdown = $converter->convert($this->cleanHtml($crawler));

        // Collapse the runs of blank lines league leaves behind.
        return trim((string) preg_replace("/\n{3,}/", "\n\n", $markdown));
    }

    private function stripNoise(Crawler $crawler): void
    {
        $selectors = ['script', 'style', 'noscript', 'svg', 'nav', 'footer', 'header', 'form', 'iframe', 'aside'];

        foreach ($selectors as $selector) {
            $crawler->filter($selector)->each(function (Crawler $node): void {
                $domNode = $node->getNode(0);
                $domNode?->parentNode?->removeChild($domNode);
            });
        }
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

    private function metaProperty(Crawler $crawler, string $property): ?string
    {
        $node = $crawler->filter("meta[property=\"{$property}\"]");

        return $node->count() > 0 ? ($node->first()->attr('content') ?: null) : null;
    }
}

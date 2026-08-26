<?php

namespace App\Services;

use App\Support\SafeHttp;
use RuntimeException;
use Symfony\Component\DomCrawler\Crawler;

class StructuredDataService
{
    /**
     * Fetch a URL and extract structured data: every JSON-LD block (decoded)
     * plus any easy microdata itemtypes, returning the distinct @type values.
     *
     * @return array{url: string, jsonld: list<mixed>, types: list<string>}
     */
    public function extract(string $url): array
    {
        $response = SafeHttp::get($url);

        if (! $response->successful()) {
            throw new RuntimeException("Upstream returned HTTP {$response->status()} for {$url}");
        }

        $crawler = new Crawler($response->body(), (string) $response->effectiveUri());

        $jsonld = $this->jsonLd($crawler);
        $types = $this->types($jsonld, $crawler);

        return [
            'url' => (string) $response->effectiveUri(),
            'jsonld' => $jsonld,
            'types' => $types,
        ];
    }

    /**
     * Decode every <script type="application/ld+json"> block. Invalid JSON is
     * skipped rather than failing the whole request.
     *
     * @return list<mixed>
     */
    private function jsonLd(Crawler $crawler): array
    {
        $blocks = [];

        $crawler->filter('script[type="application/ld+json"]')->each(function (Crawler $node) use (&$blocks): void {
            $raw = trim($node->text(''));
            if ($raw === '') {
                return;
            }

            $decoded = json_decode($raw, true);
            if (json_last_error() === JSON_ERROR_NONE && $decoded !== null) {
                $blocks[] = $decoded;
            }
        });

        return $blocks;
    }

    /**
     * Collect the distinct @type values from the JSON-LD blocks plus any
     * microdata itemtype attributes.
     *
     * @param  list<mixed>  $jsonld
     * @return list<string>
     */
    private function types(array $jsonld, Crawler $crawler): array
    {
        $types = [];

        foreach ($jsonld as $block) {
            $this->collectTypes($block, $types);
        }

        $crawler->filter('[itemtype]')->each(function (Crawler $node) use (&$types): void {
            $itemtype = (string) $node->attr('itemtype');
            $type = trim((string) parse_url($itemtype, PHP_URL_FRAGMENT)) ?: basename(rtrim($itemtype, '/'));
            if ($type !== '') {
                $types[] = $type;
            }
        });

        return array_values(array_unique($types));
    }

    /**
     * Recursively pull @type values out of a decoded JSON-LD structure.
     *
     * @param  list<string>  $types
     */
    private function collectTypes(mixed $node, array &$types): void
    {
        if (! is_array($node)) {
            return;
        }

        if (isset($node['@type'])) {
            foreach ((array) $node['@type'] as $type) {
                if (is_string($type) && $type !== '') {
                    $types[] = $type;
                }
            }
        }

        foreach ($node as $key => $value) {
            if ($key !== '@type' && is_array($value)) {
                $this->collectTypes($value, $types);
            }
        }
    }
}

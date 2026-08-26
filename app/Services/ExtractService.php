<?php

namespace App\Services;

use App\Support\SafeHttp;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Schema-driven structured extraction (roadmap Phase 2A): given a page URL and a
 * field-map schema ({ "field": "string|number|boolean" }), return a JSON object
 * with one key per requested field, filled from the page's title, meta/OpenGraph
 * tags and JSON-LD, with nulls for fields that cannot be resolved.
 *
 * When an LLM provider is configured this is where structured-output extraction
 * via laravel/ai would run; with no key (demo mode) it falls back to the
 * heuristic harvester below, which covers the common product/article fields.
 */
class ExtractService
{
    /** Field aliases → the harvested keys to try, in order. */
    private const ALIASES = [
        'title' => ['og:title', 'twitter:title', 'headline', 'name', 'title'],
        'name' => ['name', 'og:title', 'og:site_name', 'title'],
        'description' => ['og:description', 'twitter:description', 'description'],
        'image' => ['og:image', 'twitter:image', 'image', 'thumbnailurl'],
        'price' => ['price', 'offers.price', 'product:price:amount'],
        'currency' => ['pricecurrency', 'offers.pricecurrency', 'product:price:currency'],
        'url' => ['og:url', 'url'],
        'author' => ['author', 'author.name', 'article:author'],
        'brand' => ['brand', 'brand.name'],
        'sku' => ['sku', 'mpn', 'gtin'],
    ];

    /**
     * @param  array<string, string>  $schema  field name => type (string|number|boolean)
     * @return array{url: string, data: array<string, mixed>, source: string}
     */
    public function extract(string $url, array $schema): array
    {
        $response = SafeHttp::get($url);

        if (! $response->successful()) {
            throw new RuntimeException("Upstream returned HTTP {$response->status()} for {$url}");
        }

        $effective = (string) $response->effectiveUri();
        $crawler = new Crawler($response->body(), $effective);
        $harvest = $this->harvest($crawler, $effective);

        $data = [];

        foreach ($schema as $field => $type) {
            $value = $this->resolveField((string) $field, $harvest);
            $data[$field] = $value === null ? null : $this->cast($value, (string) $type);
        }

        return [
            'url' => $effective,
            'data' => $data,
            'source' => 'heuristic',
        ];
    }

    /**
     * Build a flat, lowercased key => value map from the page's title, meta and
     * OpenGraph/Twitter tags, and every JSON-LD block (dot-flattened).
     *
     * @return array<string, string>
     */
    private function harvest(Crawler $crawler, string $effective): array
    {
        $out = [];

        $title = $crawler->filter('title')->count() ? trim($crawler->filter('title')->first()->text('')) : null;
        if ($title) {
            $out['title'] = $title;
        }
        $out['url'] = $effective;

        $crawler->filter('meta[name], meta[property]')->each(function (Crawler $node) use (&$out): void {
            $key = Str::lower((string) ($node->attr('property') ?: $node->attr('name')));
            $content = $node->attr('content');
            if ($key !== '' && $content !== null && $content !== '' && ! isset($out[$key])) {
                $out[$key] = $content;
            }
        });

        $crawler->filter('script[type="application/ld+json"]')->each(function (Crawler $node) use (&$out): void {
            $decoded = json_decode(trim($node->text('')), true);
            if (is_array($decoded)) {
                foreach (Arr::dot($decoded) as $k => $v) {
                    $key = Str::lower((string) $k);
                    // Strip array indices ("offers.0.price" → "offers.price") for easier aliasing.
                    $key = (string) preg_replace('/\.\d+\./', '.', $key);
                    if ((is_string($v) || is_numeric($v)) && ! isset($out[$key])) {
                        $out[$key] = (string) $v;
                    }
                }
            }
        });

        return $out;
    }

    /**
     * @param  array<string, string>  $harvest
     */
    private function resolveField(string $field, array $harvest): ?string
    {
        $key = Str::lower($field);

        // Curated aliases take precedence (e.g. og:title over the raw <title>),
        // then an exact harvested key, then a suffix match.
        foreach (self::ALIASES[$key] ?? [] as $candidate) {
            if (isset($harvest[$candidate])) {
                return $harvest[$candidate];
            }
        }

        if (isset($harvest[$key])) {
            return $harvest[$key];
        }

        // Last resort: any harvested key that ends with the requested field name.
        foreach ($harvest as $hk => $hv) {
            if (Str::endsWith($hk, '.'.$key) || Str::endsWith($hk, ':'.$key)) {
                return $hv;
            }
        }

        return null;
    }

    private function cast(string $value, string $type): mixed
    {
        return match (Str::lower($type)) {
            'number', 'integer', 'int', 'float' => $this->castNumber($value, $type),
            'boolean', 'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? ($value !== ''),
            default => $value,
        };
    }

    private function castNumber(string $value, string $type): int|float|string
    {
        $clean = (string) preg_replace('/[^0-9.\-]/', '', $value);

        if (! is_numeric($clean)) {
            return $value;
        }

        return in_array(Str::lower($type), ['integer', 'int'], true) ? (int) $clean : (float) $clean;
    }
}

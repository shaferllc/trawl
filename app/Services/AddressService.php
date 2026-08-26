<?php

namespace App\Services;

use App\Support\SafeHttp;
use RuntimeException;
use Symfony\Component\DomCrawler\Crawler;

class AddressService
{
    public function __construct(
        private readonly BrandService $brands,
        private readonly StructuredDataService $structured,
    ) {}

    /**
     * Resolve a company's postal address. Prefers a PostalAddress / Organization
     * address from JSON-LD; otherwise falls back to a US-address regex heuristic
     * over the footer/contact text of the homepage.
     *
     * @return array{domain: string, address: string|array<string, mixed>|null, source: string}
     */
    public function address(string $input): array
    {
        $domain = $this->brands->normalizeDomain($input);
        $base = "https://{$domain}";

        try {
            $extracted = $this->structured->extract($base);
            if ($address = $this->fromJsonLd($extracted['jsonld'])) {
                return [
                    'domain' => $domain,
                    'address' => $address,
                    'source' => 'json-ld',
                ];
            }
        } catch (RuntimeException) {
            // Fall through to the HTML heuristic.
        }

        $response = SafeHttp::get($base);

        if (! $response->successful()) {
            throw new RuntimeException("Could not reach https://{$domain} (HTTP {$response->status()})");
        }

        $crawler = new Crawler($response->body(), (string) $response->effectiveUri());

        if ($address = $this->fromHtml($crawler)) {
            return [
                'domain' => $domain,
                'address' => $address,
                'source' => 'heuristic',
            ];
        }

        return [
            'domain' => $domain,
            'address' => null,
            'source' => 'none',
        ];
    }

    /**
     * Pull a postal address out of decoded JSON-LD blocks.
     *
     * @param  list<mixed>  $jsonld
     * @return string|array<string, mixed>|null
     */
    private function fromJsonLd(array $jsonld): string|array|null
    {
        foreach ($jsonld as $block) {
            if ($found = $this->searchNode($block)) {
                return $found;
            }
        }

        return null;
    }

    /**
     * @return string|array<string, mixed>|null
     */
    private function searchNode(mixed $node): string|array|null
    {
        if (! is_array($node)) {
            return null;
        }

        if (isset($node['address'])) {
            $address = $node['address'];

            if (is_string($address) && trim($address) !== '') {
                return trim($address);
            }

            if (is_array($address) && $this->looksLikePostalAddress($address)) {
                return $this->cleanPostalAddress($address);
            }
        }

        if ($this->looksLikePostalAddress($node)) {
            return $this->cleanPostalAddress($node);
        }

        foreach ($node as $key => $value) {
            if ($key !== '@type' && is_array($value)) {
                if ($found = $this->searchNode($value)) {
                    return $found;
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function looksLikePostalAddress(array $node): bool
    {
        $type = $node['@type'] ?? null;
        $type = is_array($type) ? $type : [$type];

        if (in_array('PostalAddress', $type, true)) {
            return true;
        }

        return isset($node['streetAddress']) || isset($node['postalCode']);
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     */
    private function cleanPostalAddress(array $node): array
    {
        return array_filter([
            'street' => $node['streetAddress'] ?? null,
            'locality' => $node['addressLocality'] ?? null,
            'region' => $node['addressRegion'] ?? null,
            'postal_code' => $node['postalCode'] ?? null,
            'country' => $node['addressCountry'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');
    }

    /**
     * Heuristic US-address match over the footer and contact-ish text.
     */
    private function fromHtml(Crawler $crawler): ?string
    {
        $segments = [];

        foreach (['footer', 'address', '[class*="address"]', '[class*="contact"]', '[id*="contact"]'] as $selector) {
            $crawler->filter($selector)->each(function (Crawler $node) use (&$segments): void {
                $segments[] = trim($node->text(''));
            });
        }

        $body = $crawler->filter('body');
        if ($body->count() > 0) {
            $segments[] = trim($body->first()->text(''));
        }

        // US street + city, ST ZIP: "123 Main St, Springfield, IL 62704".
        $pattern = '/\d{1,6}\s+[A-Za-z0-9.\' ]+?,\s*[A-Za-z. ]+,\s*[A-Z]{2}\s+\d{5}(?:-\d{4})?/';

        foreach ($segments as $text) {
            $text = (string) preg_replace('/\s+/', ' ', $text);
            if (preg_match($pattern, $text, $m)) {
                return trim($m[0]);
            }
        }

        return null;
    }
}

<?php

namespace App\Services;

class LogoService
{
    public function __construct(private readonly BrandService $brands) {}

    /**
     * Resolve the best available logo URL for a domain (the "Logo Link"
     * endpoint). Prefers a real apple-touch-icon / og:image over a favicon,
     * and always returns a usable URL via the Google fallback.
     *
     * @return array{domain: string, logo_url: string, candidates: list<array{type: string, url: string}>}
     */
    public function resolve(string $domain): array
    {
        $domain = $this->brands->normalizeDomain($domain);

        $candidates = [];
        try {
            $candidates = $this->brands->profile($domain)['logos'];
        } catch (\Throwable) {
            // Site unreachable — fall back to the well-known favicon endpoints.
        }

        if ($candidates === []) {
            $candidates = [
                ['type' => 'favicon', 'url' => "https://{$domain}/favicon.ico"],
                ['type' => 'fallback', 'url' => "https://www.google.com/s2/favicons?domain={$domain}&sz=128"],
            ];
        }

        return [
            'domain' => $domain,
            'logo_url' => $this->best($candidates),
            'candidates' => $candidates,
        ];
    }

    /**
     * @param  list<array{type: string, url: string}>  $candidates
     */
    private function best(array $candidates): string
    {
        $priority = ['apple-touch-icon', 'og:image', 'mask-icon', 'favicon', 'fallback'];

        foreach ($priority as $type) {
            foreach ($candidates as $candidate) {
                if ($candidate['type'] === $type) {
                    return $candidate['url'];
                }
            }
        }

        return $candidates[0]['url'];
    }
}

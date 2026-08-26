<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * The single seam for fetching a page's HTML. Defaults to a direct guarded HTTP
 * fetch (SafeHttp); when JS rendering is requested — or a direct fetch comes
 * back looking like an empty client-rendered shell — it routes the URL through a
 * self-hosted browserless/chrome pool. The browser pool is trusted infra; the
 * user-supplied target is still validated by the EgressGuard before either path.
 */
class Fetcher
{
    /**
     * Whether a browser render pool is configured. When false the Fetcher always
     * serves direct HTML, so the app runs fully in keyless/demo mode.
     */
    public function enabled(): bool
    {
        return filled(config('services.browserless.url'));
    }

    /**
     * Fetch a page. With $render === true the page is rendered in a real browser
     * (falling back to direct HTML when no pool is configured). With the default
     * the page is fetched directly, transparently upgrading to a render only when
     * the direct HTML looks like an empty JS shell and a pool is available.
     *
     * @return array{html: string, status: int, url: string, rendered: bool}
     */
    public function fetch(string $url, bool $render = false): array
    {
        EgressGuard::assertAllowed($url);

        if ($render && $this->enabled()) {
            return $this->rendered($url);
        }

        $response = SafeHttp::get($url);

        if (! $response->successful()) {
            throw new RuntimeException("Upstream returned HTTP {$response->status()} for {$url}");
        }

        $html = $response->body();

        if (! $render && $this->enabled() && $this->looksEmpty($html)) {
            try {
                return $this->rendered($url);
            } catch (RuntimeException) {
                // Render pool failed — fall back to the direct HTML we already have.
            }
        }

        return [
            'html' => $html,
            'status' => $response->status(),
            'url' => (string) $response->effectiveUri(),
            'rendered' => false,
        ];
    }

    /**
     * Render the page in the browser pool and return its fully-evaluated HTML.
     *
     * @return array{html: string, status: int, url: string, rendered: bool}
     */
    private function rendered(string $url): array
    {
        $base = rtrim((string) config('services.browserless.url'), '/');
        $token = config('services.browserless.token');
        $timeout = (int) config('services.browserless.timeout', 30);

        $endpoint = "{$base}/content".(filled($token) ? '?token='.$token : '');

        $response = Http::timeout($timeout)
            ->asJson()
            ->post($endpoint, [
                'url' => $url,
                'gotoOptions' => ['waitUntil' => 'networkidle2'],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException("Render service returned HTTP {$response->status()} for {$url}");
        }

        return [
            'html' => $response->body(),
            'status' => 200,
            'url' => $url,
            'rendered' => true,
        ];
    }

    /**
     * Heuristic: a near-empty body plus a script tag suggests a client-rendered
     * page whose real content only appears after JS runs.
     */
    private function looksEmpty(string $html): bool
    {
        $text = trim(strip_tags($html));

        return mb_strlen($text) < 200 && str_contains($html, '<script');
    }
}

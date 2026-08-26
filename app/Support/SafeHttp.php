<?php

namespace App\Support;

use App\Services\ScrapeService;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * The single outbound-fetch entry point for user-supplied URLs. Every fetch
 * passes through the EgressGuard before the request and re-validates each
 * redirect hop, so the SSRF protection cannot be bypassed by a 30x to an
 * internal address.
 */
class SafeHttp
{
    /**
     * Guarded GET. Returns a standard Laravel HTTP Response so callers keep
     * using ->successful(), ->body(), ->status(), ->effectiveUri().
     */
    public static function get(string $url, int $timeout = 15): Response
    {
        EgressGuard::assertAllowed($url);

        return Http::withHeaders(['User-Agent' => ScrapeService::USER_AGENT])
            ->withOptions(['allow_redirects' => [
                'max' => 5,
                'strict' => true,
                'referer' => false,
                'protocols' => ['http', 'https'],
                'on_redirect' => static function ($request, $response, $uri): void {
                    EgressGuard::assertAllowed((string) $uri);
                },
            ]])
            ->timeout($timeout)
            ->retry(1, 200)
            ->get($url);
    }

    /**
     * Guarded JSON POST, used for user-supplied webhook callbacks. Redirects are
     * disabled so a callback host cannot 30x us into an internal address.
     *
     * @param  array<string, mixed>  $payload
     */
    public static function postJson(string $url, array $payload, int $timeout = 10): Response
    {
        EgressGuard::assertAllowed($url);

        return Http::withHeaders(['User-Agent' => ScrapeService::USER_AGENT])
            ->withOptions(['allow_redirects' => false])
            ->timeout($timeout)
            ->asJson()
            ->post($url, $payload);
    }
}

<?php

namespace App\Services;

use App\Support\EgressGuard;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ScreenshotService
{
    /**
     * Rendered by our own browserless/chrome pool.
     */
    public const PROVIDER_BROWSERLESS = 'browserless';

    /**
     * Fallback when no browser pool is configured: WordPress mShots.
     */
    public const PROVIDER_MSHOTS = 'mshots';

    /**
     * Capture a screenshot of a page. With a browser pool configured the page is
     * rendered for real and the PNG is stored and served from our public disk;
     * otherwise we hand the URL to WordPress mShots (no headless browser).
     *
     * @return array{url: string, screenshot_url: string, provider: string, width: int, height: int}
     */
    public function screenshot(string $url, int $width = 1280, int $height = 960, bool $fullPage = false): array
    {
        EgressGuard::assertAllowed($url);

        if (filled(config('services.browserless.url'))) {
            return $this->render($url, $width, $height, $fullPage);
        }

        $screenshot = sprintf(
            'https://s.wordpress.com/mshots/v1/%s?w=%d&h=%d',
            rawurlencode($url),
            $width,
            $height,
        );

        return [
            'url' => $url,
            'screenshot_url' => $screenshot,
            'provider' => self::PROVIDER_MSHOTS,
            'width' => $width,
            'height' => $height,
        ];
    }

    /**
     * Render a real PNG in the browser pool, persist it, and return its URL.
     *
     * @return array{url: string, screenshot_url: string, provider: string, width: int, height: int}
     */
    private function render(string $url, int $width, int $height, bool $fullPage): array
    {
        $base = rtrim((string) config('services.browserless.url'), '/');
        $token = config('services.browserless.token');
        $timeout = (int) config('services.browserless.timeout', 30);

        $response = Http::timeout($timeout)
            ->asJson()
            ->post("{$base}/screenshot".(filled($token) ? '?token='.$token : ''), [
                'url' => $url,
                'options' => ['type' => 'png', 'fullPage' => $fullPage],
                'viewport' => ['width' => $width, 'height' => $height],
                'gotoOptions' => ['waitUntil' => 'networkidle2'],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException("Screenshot service returned HTTP {$response->status()} for {$url}");
        }

        $path = 'screenshots/'.hash('sha256', "{$url}|{$width}x{$height}|".($fullPage ? 'full' : 'viewport')).'.png';
        Storage::disk('public')->put($path, $response->body());

        return [
            'url' => $url,
            'screenshot_url' => Storage::disk('public')->url($path),
            'provider' => self::PROVIDER_BROWSERLESS,
            'width' => $width,
            'height' => $height,
        ];
    }
}

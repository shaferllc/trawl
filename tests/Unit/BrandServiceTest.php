<?php

use App\Services\BrandService;
use Illuminate\Support\Facades\Http;

it('normalizes domains, urls and emails to a bare host', function () {
    $service = new BrandService;

    expect($service->normalizeDomain('https://www.Example.com/path'))->toBe('example.com')
        ->and($service->normalizeDomain('jane@Acme.io'))->toBe('acme.io')
        ->and($service->normalizeDomain('stripe.com'))->toBe('stripe.com');
});

it('extracts brand colors and logos from html', function () {
    Http::fake([
        'brand.test' => Http::response(<<<'HTML'
        <html><head>
            <title>Brand</title>
            <meta name="theme-color" content="#123456">
            <link rel="apple-touch-icon" href="https://brand.test/icon.png">
            <style>.a{color:#abcdef}.b{color:#abcdef}</style>
        </head><body></body></html>
        HTML),
    ]);

    $profile = app(BrandService::class)->profile('brand.test');

    expect($profile['theme_color'])->toBe('#123456')
        ->and($profile['colors'])->toContain('#123456')
        ->and($profile['colors'])->toContain('#abcdef')
        ->and(collect($profile['logos'])->pluck('url'))->toContain('https://brand.test/icon.png');
});

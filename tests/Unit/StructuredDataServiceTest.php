<?php

use App\Services\StructuredDataService;
use Illuminate\Support\Facades\Http;

it('decodes json-ld blocks and collects distinct types', function () {
    Http::fake([
        'ld.test' => Http::response(<<<'HTML'
        <html><head>
            <script type="application/ld+json">{"@context":"https://schema.org","@type":"Organization","name":"Widgets"}</script>
            <script type="application/ld+json">{"@type":"WebSite","name":"Widgets Site"}</script>
            <script type="application/ld+json">not valid json</script>
        </head><body></body></html>
        HTML),
    ]);

    $result = app(StructuredDataService::class)->extract('https://ld.test');

    expect($result['jsonld'])->toHaveCount(2)
        ->and($result['jsonld'][0]['name'])->toBe('Widgets')
        ->and($result['types'])->toContain('Organization')
        ->and($result['types'])->toContain('WebSite');
});

it('recurses into nested json-ld graphs for types', function () {
    Http::fake([
        'ld.test' => Http::response(<<<'HTML'
        <html><head>
            <script type="application/ld+json">{"@graph":[{"@type":"BreadcrumbList"},{"@type":"Product","offers":{"@type":"Offer"}}]}</script>
        </head><body></body></html>
        HTML),
    ]);

    $result = app(StructuredDataService::class)->extract('https://ld.test');

    expect($result['types'])->toContain('BreadcrumbList')
        ->and($result['types'])->toContain('Product')
        ->and($result['types'])->toContain('Offer');
});

<?php

use App\Services\AddressService;
use Illuminate\Support\Facades\Http;

it('prefers a json-ld postal address', function () {
    Http::fake(['biz.test' => Http::response(<<<'HTML'
    <html><head>
        <script type="application/ld+json">{"@type":"Organization","name":"Biz","address":{"@type":"PostalAddress","streetAddress":"1 Infinite Loop","addressLocality":"Cupertino","addressRegion":"CA","postalCode":"95014"}}</script>
    </head><body></body></html>
    HTML)]);

    $result = app(AddressService::class)->address('biz.test');

    expect($result['source'])->toBe('json-ld')
        ->and($result['address']['street'])->toBe('1 Infinite Loop')
        ->and($result['address']['locality'])->toBe('Cupertino')
        ->and($result['address']['postal_code'])->toBe('95014');
});

it('falls back to a us-address regex heuristic over the footer', function () {
    Http::fake(['biz.test' => Http::response(<<<'HTML'
    <html><head><title>Biz</title></head><body>
        <footer>Visit us at 350 Fifth Avenue, New York, NY 10118 today.</footer>
    </body></html>
    HTML)]);

    $result = app(AddressService::class)->address('biz.test');

    expect($result['source'])->toBe('heuristic')
        ->and($result['address'])->toContain('350 Fifth Avenue')
        ->and($result['address'])->toContain('NY 10118');
});

it('returns null when no address is found', function () {
    Http::fake(['biz.test' => Http::response('<html><body><p>Nothing here.</p></body></html>')]);

    $result = app(AddressService::class)->address('biz.test');

    expect($result['address'])->toBeNull()
        ->and($result['source'])->toBe('none');
});

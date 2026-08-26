<?php

use App\Models\UsageEvent;
use Illuminate\Support\Facades\Http;

const PRODUCT_HTML = <<<'HTML'
<!doctype html>
<html><head>
    <title>Acme Widget — Store</title>
    <meta property="og:title" content="Acme Widget">
    <meta property="og:description" content="The finest widget money can buy.">
    <meta property="og:image" content="https://cdn.example.com/widget.png">
    <script type="application/ld+json">
    {"@context":"https://schema.org","@type":"Product","name":"Acme Widget",
     "sku":"AW-100","brand":{"@type":"Brand","name":"Acme"},
     "offers":{"@type":"Offer","price":"19.99","priceCurrency":"USD"}}
    </script>
</head><body><h1>Acme Widget</h1></body></html>
HTML;

it('extracts a typed object from a field-map schema', function () {
    Http::fake(['store.test' => Http::response(PRODUCT_HTML)]);

    [, $token] = userWithApiKey('pro');

    $response = $this->withToken($token)
        ->postJson('/v1/extract', [
            'url' => 'https://store.test',
            'schema' => [
                'title' => 'string',
                'price' => 'number',
                'currency' => 'string',
                'sku' => 'string',
                'missing_field' => 'string',
            ],
        ])
        ->assertOk()
        ->assertJsonPath('credits.cost', 15);

    expect($response->json('data.data.title'))->toBe('Acme Widget')
        ->and($response->json('data.data.price'))->toBe(19.99)
        ->and($response->json('data.data.currency'))->toBe('USD')
        ->and($response->json('data.data.sku'))->toBe('AW-100')
        ->and($response->json('data.data.missing_field'))->toBeNull()
        ->and($response->json('data.source'))->toBe('heuristic');

    expect(UsageEvent::where('endpoint', 'extract')->count())->toBe(1);
});

it('requires a non-empty schema', function () {
    [, $token] = userWithApiKey();

    $this->withToken($token)
        ->postJson('/v1/extract', ['url' => 'https://store.test'])
        ->assertStatus(422);
});

it('rejects an invalid field type in the schema', function () {
    [, $token] = userWithApiKey();

    $this->withToken($token)
        ->postJson('/v1/extract', [
            'url' => 'https://store.test',
            'schema' => ['title' => 'date'],
        ])
        ->assertStatus(422);
});

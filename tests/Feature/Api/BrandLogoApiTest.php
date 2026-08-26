<?php

use Illuminate\Support\Facades\Http;

const BRAND_HTML = <<<'HTML'
<html>
<head>
    <title>Acme Inc</title>
    <meta name="description" content="We make everything.">
    <meta property="og:site_name" content="Acme">
    <meta name="theme-color" content="#ff5a1f">
    <link rel="apple-touch-icon" href="/touch.png">
    <link rel="icon" href="/favicon.png">
    <style>.btn{color:#0969da;background:#ff5a1f}</style>
</head>
<body>
    <a href="https://twitter.com/acme">Twitter</a>
    <a href="https://github.com/acme">GitHub</a>
</body>
</html>
HTML;

it('builds a brand profile and debits ten credits', function () {
    Http::fake(['acme.com' => Http::response(BRAND_HTML)]);

    [, $token] = userWithApiKey('pro');

    $response = $this->withToken($token)
        ->postJson('/v1/brand', ['domain' => 'acme.com'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Acme')
        ->assertJsonPath('data.theme_color', '#ff5a1f')
        ->assertJsonPath('credits.cost', 10);

    expect($response->json('data.colors'))->toContain('#ff5a1f')
        ->and($response->json('data.socials.twitter'))->toBe('https://twitter.com/acme')
        ->and($response->json('data.socials.github'))->toBe('https://github.com/acme');

    $types = collect($response->json('data.logos'))->pluck('type');
    expect($types)->toContain('apple-touch-icon');
});

it('normalizes an email into a domain for brand lookups', function () {
    Http::fake(['acme.com' => Http::response(BRAND_HTML)]);

    [, $token] = userWithApiKey('pro');

    $this->withToken($token)
        ->postJson('/v1/brand', ['email' => 'jane@acme.com'])
        ->assertOk()
        ->assertJsonPath('data.domain', 'acme.com');
});

it('resolves a logo url with candidates', function () {
    Http::fake(['acme.com' => Http::response(BRAND_HTML)]);

    [, $token] = userWithApiKey('pro');

    $this->withToken($token)
        ->getJson('/v1/logo?domain=acme.com')
        ->assertOk()
        ->assertJsonPath('data.domain', 'acme.com')
        ->assertJsonPath('credits.cost', 10)
        ->assertJsonPath('data.logo_url', fn ($url) => str_contains($url, 'touch.png'));
});

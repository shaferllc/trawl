<?php

use App\Models\UsageEvent;
use Illuminate\Support\Facades\Http;

const COMPANY_HTML = <<<'HTML'
<html lang="en">
<head>
    <title>Acme Inc</title>
    <meta name="description" content="We make everything.">
    <meta property="og:site_name" content="Acme">
    <meta name="theme-color" content="#ff5a1f">
    <link rel="apple-touch-icon" href="/touch.png">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Inter">
    <style>.btn{color:#0969da;font-family:Inter,sans-serif}</style>
    <script type="application/ld+json">{"@context":"https://schema.org","@type":"Organization","name":"Acme","address":{"@type":"PostalAddress","streetAddress":"500 Market St","addressLocality":"San Francisco","addressRegion":"CA","postalCode":"94105"}}</script>
</head>
<body>
    <a href="https://twitter.com/acme">Twitter</a>
    <a href="https://github.com/acme">GitHub</a>
    <footer>Acme Inc, 500 Market St, San Francisco, CA 94105</footer>
</body>
</html>
HTML;

it('returns company colors', function () {
    Http::fake(['acme.com' => Http::response(COMPANY_HTML)]);
    [, $token] = userWithApiKey('pro');

    $response = $this->withToken($token)
        ->postJson('/v1/company/colors', ['domain' => 'acme.com'])
        ->assertOk()
        ->assertJsonPath('data.theme_color', '#ff5a1f')
        ->assertJsonPath('credits.cost', 10);

    expect($response->json('data.colors'))->toContain('#ff5a1f');
    expect(UsageEvent::where('endpoint', 'company.colors')->count())->toBe(1);
});

it('returns company description', function () {
    Http::fake(['acme.com' => Http::response(COMPANY_HTML)]);
    [, $token] = userWithApiKey('pro');

    $this->withToken($token)
        ->postJson('/v1/company/description', ['domain' => 'acme.com'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Acme')
        ->assertJsonPath('data.description', 'We make everything.')
        ->assertJsonPath('credits.cost', 10);

    expect(UsageEvent::where('endpoint', 'company.description')->count())->toBe(1);
});

it('returns company socials', function () {
    Http::fake(['acme.com' => Http::response(COMPANY_HTML)]);
    [, $token] = userWithApiKey('pro');

    $this->withToken($token)
        ->postJson('/v1/company/socials', ['domain' => 'acme.com'])
        ->assertOk()
        ->assertJsonPath('data.socials.twitter', 'https://twitter.com/acme')
        ->assertJsonPath('data.socials.github', 'https://github.com/acme')
        ->assertJsonPath('credits.cost', 10);

    expect(UsageEvent::where('endpoint', 'company.socials')->count())->toBe(1);
});

it('returns company fonts', function () {
    Http::fake(['acme.com' => Http::response(COMPANY_HTML)]);
    [, $token] = userWithApiKey('pro');

    $response = $this->withToken($token)
        ->postJson('/v1/company/fonts', ['domain' => 'acme.com'])
        ->assertOk()
        ->assertJsonPath('credits.cost', 10);

    expect($response->json('data.fonts'))->toContain('Inter');
    expect(UsageEvent::where('endpoint', 'company.fonts')->count())->toBe(1);
});

it('returns a company styleguide', function () {
    Http::fake(['acme.com' => Http::response(COMPANY_HTML)]);
    [, $token] = userWithApiKey('pro');

    $response = $this->withToken($token)
        ->postJson('/v1/company/styleguide', ['domain' => 'acme.com'])
        ->assertOk()
        ->assertJsonPath('data.theme_color', '#ff5a1f')
        ->assertJsonPath('credits.cost', 10);

    expect($response->json('data'))->toHaveKeys(['logos', 'colors', 'theme_color', 'fonts']);
    expect(UsageEvent::where('endpoint', 'company.styleguide')->count())->toBe(1);
});

it('returns a company address from json-ld', function () {
    Http::fake(['acme.com' => Http::response(COMPANY_HTML)]);
    [, $token] = userWithApiKey('pro');

    $response = $this->withToken($token)
        ->postJson('/v1/company/address', ['domain' => 'acme.com'])
        ->assertOk()
        ->assertJsonPath('data.source', 'json-ld')
        ->assertJsonPath('credits.cost', 10);

    expect($response->json('data.address.locality'))->toBe('San Francisco');
    expect(UsageEvent::where('endpoint', 'company.address')->count())->toBe(1);
});

it('classifies a company into a naics code (demo heuristic)', function () {
    [, $token] = userWithApiKey('pro');

    $response = $this->withToken($token)
        ->postJson('/v1/classify/naics', ['company' => 'Acme Software Inc'])
        ->assertOk()
        ->assertJsonPath('data.scheme', 'naics')
        ->assertJsonPath('data.demo', true)
        ->assertJsonPath('data.code', '511210')
        ->assertJsonPath('credits.cost', 10);

    expect(UsageEvent::where('endpoint', 'classify.naics')->count())->toBe(1);
});

it('classifies a company into a sic code (demo heuristic)', function () {
    [, $token] = userWithApiKey('pro');

    $this->withToken($token)
        ->postJson('/v1/classify/sic', ['company' => 'Joe Coffee Shop'])
        ->assertOk()
        ->assertJsonPath('data.scheme', 'sic')
        ->assertJsonPath('data.code', '5812')
        ->assertJsonPath('credits.cost', 10);

    expect(UsageEvent::where('endpoint', 'classify.sic')->count())->toBe(1);
});

it('identifies a merchant from a transaction descriptor', function () {
    Http::fake(['*' => Http::response('', 404)]);
    [, $token] = userWithApiKey('pro');

    $response = $this->withToken($token)
        ->postJson('/v1/transaction', ['descriptor' => 'SQ *BLUE BOTTLE COFFEE OAKLAND CA'])
        ->assertOk()
        ->assertJsonPath('credits.cost', 10);

    expect($response->json('data.merchant'))->toContain('Blue Bottle')
        ->and($response->json('data.guessed_domain'))->toEndWith('.com');

    expect(UsageEvent::where('endpoint', 'transaction')->count())->toBe(1);
});

it('rejects a company colors request without an api key', function () {
    $this->postJson('/v1/company/colors', ['domain' => 'acme.com'])
        ->assertStatus(401)
        ->assertJsonPath('error.code', 'unauthorized');
});

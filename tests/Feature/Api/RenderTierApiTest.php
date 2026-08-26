<?php

use App\Support\EgressGuard;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

const SPA_SHELL = '<html><head><title>App</title></head><body><div id="app"></div><script src="/app.js"></script></body></html>';
const RENDERED_HTML = '<html><head><title>App</title></head><body><h1>Rendered Heading</h1><p>Content that only exists after JS runs.</p></body></html>';

it('renders via the browser pool when render:true and a pool is configured', function () {
    config(['services.browserless.url' => 'http://browser.test', 'services.browserless.token' => 'secret']);

    Http::fake([
        'browser.test/*' => Http::response(RENDERED_HTML),
        '*' => Http::response(SPA_SHELL),
    ]);

    [, $token] = userWithApiKey();

    $response = $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'https://spa.test', 'render' => true])
        ->assertOk()
        ->assertJsonPath('data.rendered', true)
        ->assertJsonPath('credits.cost', 1);

    expect($response->json('data.content'))->toContain('Rendered Heading');

    Http::assertSent(fn ($request) => str_starts_with($request->url(), 'http://browser.test/content'));
});

it('falls back to direct html when render is requested but no pool is configured', function () {
    config(['services.browserless.url' => null]);

    Http::fake(['spa.test' => Http::response(RENDERED_HTML)]);

    [, $token] = userWithApiKey();

    $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'https://spa.test', 'render' => true])
        ->assertOk()
        ->assertJsonPath('data.rendered', false);

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'browser'));
});

it('auto-upgrades an empty JS shell to a rendered fetch', function () {
    config(['services.browserless.url' => 'http://browser.test']);

    Http::fake([
        'browser.test/*' => Http::response(RENDERED_HTML),
        'spa.test' => Http::response(SPA_SHELL),
    ]);

    [, $token] = userWithApiKey();

    $response = $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'https://spa.test'])
        ->assertOk()
        ->assertJsonPath('data.rendered', true);

    expect($response->json('data.content'))->toContain('Rendered Heading');
});

it('does not upgrade a content-rich page', function () {
    config(['services.browserless.url' => 'http://browser.test']);

    Http::fake([
        'browser.test/*' => Http::response(RENDERED_HTML),
        'rich.test' => Http::response('<html><body><h1>Real</h1>'.str_repeat('<p>Plenty of server-rendered content here.</p>', 20).'</body></html>'),
    ]);

    [, $token] = userWithApiKey();

    $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'https://rich.test'])
        ->assertOk()
        ->assertJsonPath('data.rendered', false);

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'browser'));
});

it('enforces the egress guard on the render target', function () {
    config(['services.browserless.url' => 'http://browser.test']);
    EgressGuard::resolveUsing(fn (): array => ['127.0.0.1']);

    Http::fake(['browser.test/*' => Http::response(RENDERED_HTML)]);

    [, $token] = userWithApiKey();

    $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'https://internal.test', 'render' => true])
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'invalid_url');

    Http::assertNothingSent();
});

it('captures a real screenshot via the browser pool and stores it', function () {
    config(['services.browserless.url' => 'http://browser.test']);
    Storage::fake('public');

    Http::fake(['browser.test/*' => Http::response('PNGBYTES', 200)]);

    [, $token] = userWithApiKey();

    $response = $this->withToken($token)
        ->getJson('/v1/screenshot?url='.urlencode('https://site.test/page'))
        ->assertOk()
        ->assertJsonPath('data.provider', 'browserless')
        ->assertJsonPath('credits.cost', 1);

    expect($response->json('data.screenshot_url'))->toContain('screenshots/');
    expect(Storage::disk('public')->allFiles('screenshots'))->toHaveCount(1);

    Http::assertSent(fn ($request) => str_starts_with($request->url(), 'http://browser.test/screenshot'));
});

it('falls back to an mshots screenshot url when no pool is configured', function () {
    config(['services.browserless.url' => null]);

    [, $token] = userWithApiKey();

    $this->withToken($token)
        ->getJson('/v1/screenshot?url='.urlencode('https://site.test/page'))
        ->assertOk()
        ->assertJsonPath('data.provider', 'mshots');
});

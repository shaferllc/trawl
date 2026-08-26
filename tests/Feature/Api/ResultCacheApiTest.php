<?php

use App\Models\UsageEvent;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

const CACHE_HTML = '<html><head><title>Cached</title></head><body><h1>Hello cache</h1></body></html>';

beforeEach(function () {
    // The result cache is off by default in the test env; turn it on here, and
    // start from an empty store so results don't leak between tests.
    config(['trawl.result_cache.enabled' => true, 'trawl.result_cache.ttl' => 300]);
    Cache::flush();
});

it('serves the second call from cache without re-fetching, but still bills', function () {
    Http::fake(['cache.test' => Http::response(CACHE_HTML)]);

    [, $token] = userWithApiKey();

    $first = $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'https://cache.test'])
        ->assertOk()
        ->assertJsonPath('credits.cached', false);

    $second = $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'https://cache.test'])
        ->assertOk()
        ->assertJsonPath('credits.cached', true);

    expect($second->json('data.content'))->toBe($first->json('data.content'));

    // Fetched upstream once...
    Http::assertSentCount(1);
    // ...but billed both times — we sell the result, not the fetch.
    expect(UsageEvent::where('endpoint', 'scrape')->count())->toBe(2);
});

it('bypasses a cached entry when cache:false is passed', function () {
    Http::fake(['cache.test' => Http::response(CACHE_HTML)]);

    [, $token] = userWithApiKey();

    $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'https://cache.test'])
        ->assertOk();

    $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'https://cache.test', 'cache' => false])
        ->assertOk()
        ->assertJsonPath('credits.cached', false);

    Http::assertSentCount(2);
});

it('keys the cache on options so a different format misses', function () {
    Http::fake(['cache.test' => Http::response(CACHE_HTML)]);

    [, $token] = userWithApiKey();

    $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'https://cache.test', 'format' => 'markdown'])
        ->assertOk();

    $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'https://cache.test', 'format' => 'html'])
        ->assertOk()
        ->assertJsonPath('credits.cached', false);

    Http::assertSentCount(2);
});

it('does not cache a failed fetch', function () {
    // First fetch fails, second succeeds — the error must not be cached.
    Http::fake([
        'cache.test' => Http::sequence()
            ->push('down', 500)
            ->push(CACHE_HTML, 200),
    ]);

    [, $token] = userWithApiKey();

    $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'https://cache.test'])
        ->assertStatus(502);

    $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'https://cache.test'])
        ->assertOk()
        ->assertJsonPath('credits.cached', false);

    Http::assertSentCount(2);
});

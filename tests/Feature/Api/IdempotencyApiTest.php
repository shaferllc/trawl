<?php

use App\Models\ApiJob;
use App\Models\UsageEvent;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['trawl.idempotency.enabled' => true]);
    Cache::flush();
});

it('replays a stored response for a repeated key without re-running or re-billing', function () {
    Http::fake(['cache.test' => Http::response('<html><head><title>T</title></head><body>ok</body></html>')]);

    [, $token] = userWithApiKey('pro');

    $first = $this->withToken($token)
        ->withHeaders(['Idempotency-Key' => 'abc-123'])
        ->postJson('/v1/scrape', ['url' => 'https://cache.test'])
        ->assertOk();

    $second = $this->withToken($token)
        ->withHeaders(['Idempotency-Key' => 'abc-123'])
        ->postJson('/v1/scrape', ['url' => 'https://cache.test'])
        ->assertOk();

    $second->assertHeader('Idempotency-Replayed', 'true');
    expect($second->json())->toEqual($first->json());

    // Upstream hit once, billed once.
    Http::assertSentCount(1);
    expect(UsageEvent::where('endpoint', 'scrape')->count())->toBe(1);
});

it('rejects a reused key with a different request body', function () {
    Http::fake(['*' => Http::response('<html><body>ok</body></html>')]);

    [, $token] = userWithApiKey('pro');

    $this->withToken($token)
        ->withHeaders(['Idempotency-Key' => 'dup'])
        ->postJson('/v1/scrape', ['url' => 'https://one.test'])
        ->assertOk();

    $this->withToken($token)
        ->withHeaders(['Idempotency-Key' => 'dup'])
        ->postJson('/v1/scrape', ['url' => 'https://two.test'])
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'idempotency_conflict');
});

it('runs independently for different keys', function () {
    Http::fake(['cache.test' => Http::response('<html><body>ok</body></html>')]);

    [, $token] = userWithApiKey('pro');

    $this->withToken($token)
        ->withHeaders(['Idempotency-Key' => 'k1'])
        ->postJson('/v1/scrape', ['url' => 'https://cache.test'])
        ->assertOk();

    $this->withToken($token)
        ->withHeaders(['Idempotency-Key' => 'k2'])
        ->postJson('/v1/scrape', ['url' => 'https://cache.test'])
        ->assertOk();

    Http::assertSentCount(2);
    expect(UsageEvent::where('endpoint', 'scrape')->count())->toBe(2);
});

it('bills twice without an idempotency key', function () {
    Http::fake(['cache.test' => Http::response('<html><body>ok</body></html>')]);

    [, $token] = userWithApiKey('pro');

    $this->withToken($token)->postJson('/v1/scrape', ['url' => 'https://cache.test'])->assertOk();
    $this->withToken($token)->postJson('/v1/scrape', ['url' => 'https://cache.test'])->assertOk();

    expect(UsageEvent::where('endpoint', 'scrape')->count())->toBe(2);
});

it('is idempotent for async crawl — one job for a repeated key', function () {
    Http::fake([
        'site.test' => Http::response('<html><head><title>Home</title></head><body><h1>Home</h1></body></html>'),
        '*' => Http::response('<html><body>other</body></html>'),
    ]);

    [, $token] = userWithApiKey('pro');

    $first = $this->withToken($token)
        ->withHeaders(['Idempotency-Key' => 'crawl-1'])
        ->postJson('/v1/crawl', ['url' => 'https://site.test', 'max_pages' => 1])
        ->assertStatus(202);

    $second = $this->withToken($token)
        ->withHeaders(['Idempotency-Key' => 'crawl-1'])
        ->postJson('/v1/crawl', ['url' => 'https://site.test', 'max_pages' => 1])
        ->assertStatus(202);

    expect($second->json('data.job_id'))->toBe($first->json('data.job_id'))
        ->and(ApiJob::count())->toBe(1);
});

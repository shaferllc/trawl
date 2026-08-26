<?php

use App\Models\UsageEvent;
use Illuminate\Support\Facades\Http;

it('rejects requests without an api key', function () {
    $this->postJson('/v1/scrape', ['url' => 'https://example.com'])
        ->assertStatus(401)
        ->assertJsonPath('error.code', 'unauthorized');
});

it('scrapes a url to markdown and debits one credit', function () {
    Http::fake([
        'example.com' => Http::response('<html><head><title>Example</title></head><body><h1>Hello</h1><p>World of data.</p></body></html>'),
    ]);

    [$user, $token] = userWithApiKey();

    $response = $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'https://example.com'])
        ->assertOk()
        ->assertJsonPath('data.title', 'Example')
        ->assertJsonPath('credits.cost', 1)
        ->assertJsonPath('credits.remaining', 499);

    expect($response->json('data.content'))->toContain('Hello');

    $event = UsageEvent::first();
    expect($event->endpoint)->toBe('scrape')
        ->and($event->credits)->toBe(1)
        ->and($event->organization_id)->toBe($user->currentOrganization()->id)
        ->and($event->user_id)->toBe($user->id);
});

it('returns 402 when the plan credits are exhausted', function () {
    Http::fake(['*' => Http::response('<html><body>ok</body></html>')]);

    [$user, $token] = userWithApiKey();
    $org = $user->currentOrganization();
    // Burn the entire free allowance.
    UsageEvent::create([
        'organization_id' => $org->id,
        'user_id' => $user->id,
        'endpoint' => 'scrape',
        'credits' => $org->creditsIncluded(),
    ]);

    $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'https://example.com'])
        ->assertStatus(402)
        ->assertJsonPath('error.code', 'insufficient_credits');
});

it('rate limits according to the plan', function () {
    Http::fake(['*' => Http::response('<html><body>ok</body></html>')]);

    [, $token] = userWithApiKey('free'); // 10 req/min

    foreach (range(1, 10) as $i) {
        $this->withToken($token)->postJson('/v1/scrape', ['url' => 'https://example.com'])->assertOk();
    }

    $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'https://example.com'])
        ->assertStatus(429)
        ->assertJsonPath('error.code', 'rate_limited');
});

it('returns a 502 envelope when the upstream fails without billing', function () {
    Http::fake(['*' => Http::response('nope', 503)]);

    [$user, $token] = userWithApiKey();

    $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'https://example.com'])
        ->assertStatus(502)
        ->assertJsonPath('error.code', 'upstream_error');

    expect($user->currentOrganization()->creditsUsed())->toBe(0);
});

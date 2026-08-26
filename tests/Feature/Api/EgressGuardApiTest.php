<?php

use App\Models\UsageEvent;

it('blocks an SSRF attempt to the cloud metadata endpoint with 422', function () {
    [, $token] = userWithApiKey('pro');

    $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'http://169.254.169.254/latest/meta-data/'])
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'invalid_url');

    // A blocked fetch is never billed.
    expect(UsageEvent::count())->toBe(0);
});

it('blocks a private-range target on the brand endpoint', function () {
    [, $token] = userWithApiKey('pro');

    $this->withToken($token)
        ->postJson('/v1/brand', ['domain' => '10.0.0.1'])
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'invalid_url');
});

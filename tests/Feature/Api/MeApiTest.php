<?php

use App\Models\UsageEvent;

it('reports plan and credit usage for the current period', function () {
    [$user, $token] = userWithApiKey('pro');
    $org = $user->currentOrganization();

    UsageEvent::create(['organization_id' => $org->id, 'user_id' => $user->id, 'endpoint' => 'brand', 'credits' => 30]);

    $this->withToken($token)
        ->getJson('/v1/me')
        ->assertOk()
        ->assertJsonPath('data.plan.key', 'pro')
        ->assertJsonPath('data.plan.rate_limit_per_minute', 300)
        ->assertJsonPath('data.credits.included', 200000)
        ->assertJsonPath('data.credits.used', 30)
        ->assertJsonPath('data.credits.remaining', 199970);
});

it('does not bill the me endpoint', function () {
    [$user, $token] = userWithApiKey();

    $this->withToken($token)->getJson('/v1/me')->assertOk();

    expect($user->currentOrganization()->creditsUsed())->toBe(0);
});

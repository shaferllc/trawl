<?php

use App\Models\UsageEvent;
use Illuminate\Support\Facades\Http;

it('redirects to the best logo and records a logo_link request', function () {
    // Site unreachable → LogoService falls back to the favicon URL.
    Http::fake(['*' => Http::response('', 500)]);

    $user = orgUser('free');
    $org = $user->currentOrganization();
    $token = $org->logoLinkToken();

    $this->get("/logo/apple.com?token={$token}")
        ->assertRedirect('https://apple.com/favicon.ico')
        ->assertHeader('Cache-Control', 'max-age=86400, public');

    expect($org->fresh()->logoLinkRequestsUsed())->toBe(1);
});

it('does not consume API credits', function () {
    Http::fake(['*' => Http::response('', 500)]);

    $user = orgUser('free');
    $org = $user->currentOrganization();

    $this->get('/logo/apple.com?token='.$org->logoLinkToken())->assertRedirect();

    expect($org->fresh()->creditsUsed())->toBe(0);
});

it('rejects a missing or invalid token', function () {
    $this->getJson('/logo/apple.com')
        ->assertStatus(401)
        ->assertJsonPath('error.code', 'invalid_token');

    $this->getJson('/logo/apple.com?token=pk_live_nope')
        ->assertStatus(401)
        ->assertJsonPath('error.code', 'invalid_token');
});

it('returns 402 when the logo link quota is exhausted', function () {
    config(['plans.plans.free.logo_link_requests' => 1]);
    Http::fake(['*' => Http::response('', 500)]);

    $user = orgUser('free');
    $org = $user->currentOrganization();
    $token = $org->logoLinkToken();

    // First request consumes the single included Logo Link request.
    $this->get("/logo/apple.com?token={$token}")->assertRedirect();

    $this->getJson("/logo/apple.com?token={$token}")
        ->assertStatus(402)
        ->assertJsonPath('error.code', 'logo_link_quota_exceeded');

    expect(UsageEvent::where('endpoint', 'logo_link')->count())->toBe(1);
});

it('exposes the logo link block on /v1/me', function () {
    [$user, $apiToken] = userWithApiKey('pro');

    $response = $this->withToken($apiToken)
        ->getJson('/v1/me')
        ->assertOk()
        ->assertJsonPath('data.logo_link.included', 2_500_000)
        ->assertJsonPath('data.logo_link.used', 0);

    expect($response->json('data.logo_link.token'))->toStartWith('pk_live_');
});

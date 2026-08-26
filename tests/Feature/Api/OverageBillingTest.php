<?php

use App\Models\Organization;
use App\Models\UsageEvent;
use App\Models\User;
use Illuminate\Support\Facades\Http;

/**
 * Record a single usage event burning $credits against the org's current period.
 */
function burn(Organization $org, User $user, int $credits): void
{
    UsageEvent::create([
        'organization_id' => $org->id,
        'user_id' => $user->id,
        'endpoint' => 'scrape',
        'credits' => $credits,
    ]);
}

it('hard-caps a free plan with no overage', function () {
    [$user, $token] = userWithApiKey('free');
    $org = $user->currentOrganization();
    burn($org, $user, $org->creditsIncluded());

    $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'https://example.com'])
        ->assertStatus(402)
        ->assertJsonPath('error.code', 'insufficient_credits');
});

it('lets a paid plan spend into overage in demo mode', function () {
    Http::fake(['*' => Http::response('<html><body>ok</body></html>')]);

    [$user, $token] = userWithApiKey('pro');
    $org = $user->currentOrganization();
    burn($org, $user, $org->creditsIncluded()); // exhaust the included allowance

    $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'https://example.com'])
        ->assertOk();

    expect($org->fresh()->overageCreditsUsed())->toBe(1);
});

it('blocks at the overage ceiling', function () {
    [$user, $token] = userWithApiKey('pro');
    $org = $user->currentOrganization();
    burn($org, $user, $org->creditsIncluded() + $org->overageAllowance());

    $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'https://example.com'])
        ->assertStatus(402)
        ->assertJsonPath('error.code', 'insufficient_credits');
});

it('blocks overage on a live account without a payment method', function () {
    config(['cashier.secret' => 'sk_test_x']);

    [$user, $token] = userWithApiKey('pro');
    $org = $user->currentOrganization();
    burn($org, $user, $org->creditsIncluded());

    expect($org->overageEnabled())->toBeFalse();

    $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'https://example.com'])
        ->assertStatus(402);
});

it('allows overage on a live account with a payment method', function () {
    config(['cashier.secret' => 'sk_test_x']);
    Http::fake(['*' => Http::response('<html><body>ok</body></html>')]);

    [$user, $token] = userWithApiKey('pro');
    $org = $user->currentOrganization();
    $org->forceFill(['stripe_id' => 'cus_x', 'pm_type' => 'card', 'pm_last_four' => '4242'])->save();
    burn($org, $user, $org->creditsIncluded());

    $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'https://example.com'])
        ->assertOk();
});

it('reports overage details on /v1/me', function () {
    [$user, $token] = userWithApiKey('pro');
    $org = $user->currentOrganization();
    burn($org, $user, $org->creditsIncluded() + 50_000);

    $this->withToken($token)
        ->getJson('/v1/me')
        ->assertOk()
        ->assertJsonPath('data.overage.enabled', true)
        ->assertJsonPath('data.overage.credits_used', 50_000)
        ->assertJsonPath('data.overage.price_per_10k', 9)
        ->assertJsonPath('data.overage.cost', 45);
});

it('skips meter reporting in keyless mode', function () {
    $this->artisan('billing:report-usage')->assertSuccessful();
});

<?php

use App\Models\Organization;
use App\Models\User;
use Laravel\Cashier\Cashier;

it('bills the organization, not the user', function () {
    expect(Cashier::$customerModel)->toBe(Organization::class);

    $org = Organization::factory()->create();

    // The Billable contract resolves onto the organization.
    expect(method_exists($org, 'newSubscription'))->toBeTrue()
        ->and(method_exists(User::factory()->make(), 'newSubscription'))->toBeFalse();
});

it('keys subscriptions by organization_id', function () {
    $org = Organization::factory()->create();

    expect($org->subscriptions()->getForeignKeyName())->toBe('organization_id');
});

it('treats a stored payment method on the org as billable', function () {
    config(['cashier.secret' => 'sk_test_x']);

    $org = Organization::factory()->plan('pro')->create();
    expect($org->overageEnabled())->toBeFalse();

    $org->forceFill(['stripe_id' => 'cus_x', 'pm_type' => 'card', 'pm_last_four' => '4242'])->save();
    expect($org->fresh()->overageEnabled())->toBeTrue();
});

it('resolves the organization as the billable from a stripe customer id', function () {
    $org = Organization::factory()->create();
    $org->forceFill(['stripe_id' => 'cus_resolve_me'])->save();

    expect(Cashier::findBillable('cus_resolve_me')?->is($org))->toBeTrue();
});

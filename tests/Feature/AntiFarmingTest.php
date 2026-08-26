<?php

use App\Models\Organization;
use App\Models\User;

it('rejects registration from a disposable email domain', function () {
    $this->post('/register', [
        'name' => 'Spammer',
        'email' => 'throwaway@mailinator.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('email');

    expect(User::where('email', 'throwaway@mailinator.com')->exists())->toBeFalse();
});

it('allows registration from a normal email domain', function () {
    $this->post('/register', [
        'name' => 'Real Person',
        'email' => 'real@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    expect(User::where('email', 'real@example.com')->exists())->toBeTrue();
});

it('caps the number of free organizations a user may own', function () {
    config(['trawl.anti_farming.max_free_organizations' => 2]);

    $user = User::factory()->create();
    $user->organizations()->attach(Organization::factory()->create(), ['role' => 'owner']);

    expect($user->canOwnAnotherFreeOrganization())->toBeTrue();

    $user->organizations()->attach(Organization::factory()->create(), ['role' => 'owner']);

    expect($user->fresh()->canOwnAnotherFreeOrganization())->toBeFalse();
});

it('does not count paid organizations toward the free cap', function () {
    config(['trawl.anti_farming.max_free_organizations' => 1]);

    $user = User::factory()->create();
    $user->organizations()->attach(Organization::factory()->plan('pro')->create(), ['role' => 'owner']);
    $user->organizations()->attach(Organization::factory()->plan('scale')->create(), ['role' => 'owner']);

    expect($user->ownedFreeOrganizationsCount())->toBe(0)
        ->and($user->canOwnAnotherFreeOrganization())->toBeTrue();
});

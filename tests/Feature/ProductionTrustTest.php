<?php

use App\Models\Organization;
use App\Models\User;

it('renders the terms of service page', function () {
    $this->get('/terms')->assertOk()->assertSee('Terms of Service');
});

it('renders the status page', function () {
    $this->get('/status')->assertOk()->assertSee('System status');
});

it('reports healthy on the deep health check', function () {
    $this->getJson('/health')
        ->assertOk()
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('checks.database', true)
        ->assertJsonPath('checks.cache', true);
});

it('adds Sunset headers to deprecated endpoints', function () {
    config(['trawl.deprecations' => ['api.v1.me' => '2027-01-01']]);

    [, $token] = userWithApiKey('free');

    $response = $this->withToken($token)->getJson('/v1/me')->assertOk();

    expect($response->headers->get('Deprecation'))->toBe('true')
        ->and($response->headers->get('Sunset'))->not->toBeNull();
});

it('leaves non-deprecated endpoints without Sunset headers', function () {
    [, $token] = userWithApiKey('free');

    $response = $this->withToken($token)->getJson('/v1/me')->assertOk();

    expect($response->headers->get('Sunset'))->toBeNull();
});

it('forbids non-admins from the admin area', function () {
    $user = User::factory()->create(['email' => 'nobody@example.com']);

    $this->actingAs($user)->get('/admin/organizations')->assertForbidden();
});

it('lets an admin suspend and reinstate an organization', function () {
    config(['trawl.admin_emails' => ['boss@trawl.dev']]);

    $admin = User::factory()->create(['email' => 'boss@trawl.dev']);
    $org = Organization::factory()->create();

    Livewire::actingAs($admin)
        ->test('pages::admin-organizations')
        ->call('suspend', $org->id);

    expect($org->fresh()->isSuspended())->toBeTrue();

    Livewire::actingAs($admin)
        ->test('pages::admin-organizations')
        ->call('unsuspend', $org->id);

    expect($org->fresh()->isSuspended())->toBeFalse();
});

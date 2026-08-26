<?php

use App\Models\ApiKey;
use Livewire\Livewire;

it('creates a key and shows the plaintext exactly once', function () {
    $user = orgUser();
    $this->actingAs($user);

    Livewire::test('pages::api-keys')
        ->set('name', 'Production')
        ->call('createKey')
        ->assertSet('plaintext', fn ($value) => str_starts_with($value, 'tk_live_'));

    $org = $user->currentOrganization();
    $key = $org->apiKeys()->first();
    expect($key->name)->toBe('Production')
        ->and($key->hash)->toHaveLength(64)
        ->and($key->user_id)->toBe($user->id)
        ->and($org->apiKeys()->count())->toBe(1);
});

it('resolves an active key but not a revoked one', function () {
    [$user, $plaintext] = userWithApiKey();
    $org = $user->currentOrganization();

    expect(ApiKey::resolve($plaintext)?->is($org->apiKeys->first()))->toBeTrue();

    $org->apiKeys()->first()->forceFill(['revoked_at' => now()])->save();

    expect(ApiKey::resolve($plaintext))->toBeNull();
});

it('revokes a key through the component', function () {
    [$user] = userWithApiKey();
    $this->actingAs($user);

    $org = $user->currentOrganization();

    Livewire::test('pages::api-keys')->call('revoke', $org->apiKeys()->first()->id);

    expect($org->apiKeys()->first()->fresh()->isRevoked())->toBeTrue();
});

it('only lists keys for the current organization', function () {
    [$user] = userWithApiKey();
    $this->actingAs($user);

    // A key belonging to a different organization the user is not part of.
    [$other] = userWithApiKey();
    $otherKey = $other->currentOrganization()->apiKeys()->first();

    Livewire::test('pages::api-keys')
        ->assertSee($user->currentOrganization()->apiKeys()->first()->maskedLabel())
        ->assertDontSee($otherKey->maskedLabel());
});

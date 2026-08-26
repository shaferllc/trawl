<?php

use App\Models\ApiKey;
use App\Models\Organization;
use App\Models\OrganizationInvitation;
use App\Models\UsageEvent;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Laravel\Fortify\Features;
use Livewire\Livewire;

it('auto-provisions an owner organization on registration', function () {
    if (! Features::enabled(Features::registration())) {
        $this->markTestSkipped('Registration is disabled.');
    }

    $this->post(route('register.store'), [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'ada@example.com')->firstOrFail();
    $org = $user->organizations()->first();

    expect($org)->not->toBeNull()
        ->and($org->name)->toBe("Ada Lovelace's Organization")
        ->and($org->isOwner($user))->toBeTrue()
        ->and(session('current_organization_id'))->toBe($org->id);
});

it('keeps usage isolated between organizations', function () {
    Http::fake(['example.com' => Http::response('<html><head><title>Hi</title></head><body><p>Body.</p></body></html>')]);

    [$userA, $tokenA] = userWithApiKey('pro');
    [$userB] = userWithApiKey('pro');

    $orgA = $userA->currentOrganization();
    $orgB = $userB->currentOrganization();

    $this->withToken($tokenA)
        ->postJson('/v1/scrape', ['url' => 'https://example.com'])
        ->assertOk();

    expect(UsageEvent::where('organization_id', $orgA->id)->count())->toBe(1)
        ->and(UsageEvent::where('organization_id', $orgB->id)->count())->toBe(0)
        ->and($orgA->creditsUsed())->toBe(1)
        ->and($orgB->creditsUsed())->toBe(0);
});

it('meters the organization rather than the user', function () {
    Http::fake(['example.com' => Http::response('<html><head><title>Hi</title></head><body><p>Body.</p></body></html>')]);

    [$user, $token] = userWithApiKey('pro');
    $org = $user->currentOrganization();

    $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'https://example.com'])
        ->assertOk();

    $event = UsageEvent::first();
    expect($event->organization_id)->toBe($org->id)
        ->and($event->user_id)->toBe($user->id);
});

it('issues api keys owned by the organization and attributed to the creator', function () {
    $user = orgUser('pro');
    $org = $user->currentOrganization();

    [$key] = ApiKey::issue($org, $user, 'server');

    expect($key->organization_id)->toBe($org->id)
        ->and($key->user_id)->toBe($user->id)
        ->and($key->creator->is($user))->toBeTrue()
        ->and($key->organization->is($org))->toBeTrue();
});

it('lets an admin switch the current organization', function () {
    $user = orgUser();
    $second = Organization::factory()->create();
    $second->users()->attach($user, ['role' => 'owner']);
    $this->actingAs($user);

    Livewire::test('pages::organizations')->call('switchTo', $second->id);

    expect(session('current_organization_id'))->toBe($second->id);
});

it('creates an invitation an admin can share', function () {
    $user = orgUser();
    $this->actingAs($user);

    Livewire::test('pages::organizations')
        ->set('inviteEmail', 'teammate@example.com')
        ->set('inviteRole', 'member')
        ->call('invite');

    $invitation = $user->currentOrganization()->invitations()->first();
    expect($invitation)->not->toBeNull()
        ->and($invitation->email)->toBe('teammate@example.com')
        ->and($invitation->isExpired())->toBeFalse();
});

it('accepts an invitation for a matching email', function () {
    $owner = orgUser();
    $org = $owner->currentOrganization();
    $invitation = OrganizationInvitation::createFor($org, 'invitee@example.com', 'admin');

    $invitee = User::factory()->create(['email' => 'invitee@example.com']);
    $this->actingAs($invitee);

    $this->get(route('invitations.accept', $invitation->token))
        ->assertRedirect(route('organizations'));

    expect($org->fresh()->users()->whereKey($invitee->id)->exists())->toBeTrue()
        ->and(OrganizationInvitation::where('token', $invitation->token)->exists())->toBeFalse();
});

it('rejects an invitation accepted by a different email', function () {
    $owner = orgUser();
    $org = $owner->currentOrganization();
    $invitation = OrganizationInvitation::createFor($org, 'invitee@example.com', 'member');

    $this->actingAs(User::factory()->create(['email' => 'someone-else@example.com']));

    $this->get(route('invitations.accept', $invitation->token))->assertForbidden();

    expect($org->fresh()->users()->count())->toBe(1);
});

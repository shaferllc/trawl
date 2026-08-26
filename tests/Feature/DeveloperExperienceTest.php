<?php

use App\Models\Organization;
use App\Models\OrganizationInvitation;
use App\Notifications\OrganizationInvitationNotification;
use Illuminate\Support\Facades\Notification;

it('emails an invitation with the accept link when one is created', function () {
    Notification::fake();

    $org = Organization::factory()->create();
    $invitation = OrganizationInvitation::createFor($org, 'teammate@example.com', 'member');

    Notification::assertSentOnDemand(
        OrganizationInvitationNotification::class,
        function ($notification, $channels, $notifiable) use ($invitation) {
            return in_array('mail', $channels, true)
                && $notification->invitation->is($invitation)
                && $notifiable->routes['mail'] === 'teammate@example.com';
        },
    );
});

it('renders the interactive API reference from the OpenAPI spec', function () {
    $this->get('/reference')
        ->assertOk()
        ->assertSee('api-reference', false)
        ->assertSee('openapi.json', false);
});

it('dumps the OpenAPI spec to a file for SDK generation', function () {
    $path = storage_path('framework/testing/openapi-test.json');
    @unlink($path);

    $this->artisan('openapi:dump', ['path' => $path])->assertSuccessful();

    expect(file_exists($path))->toBeTrue();

    $spec = json_decode((string) file_get_contents($path), true);
    expect($spec['openapi'])->toBe('3.1.0')
        ->and($spec['paths'])->not->toBeEmpty();

    @unlink($path);
});

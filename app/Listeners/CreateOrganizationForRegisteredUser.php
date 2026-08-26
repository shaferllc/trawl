<?php

namespace App\Listeners;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Auth\Events\Registered;

class CreateOrganizationForRegisteredUser
{
    /**
     * Provision a personal organization for a newly registered user, attach them
     * as the owner, and make it their current organization for the session.
     */
    public function handle(Registered $event): void
    {
        $user = $event->user;

        if (! $user instanceof User) {
            return;
        }

        $organization = Organization::create([
            'name' => $user->name."'s Organization",
        ]);

        $organization->users()->attach($user, ['role' => 'owner']);

        session(['current_organization_id' => $organization->id]);
    }
}

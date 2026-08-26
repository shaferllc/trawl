<?php

namespace App\Models;

use App\Notifications\OrganizationInvitationNotification;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

#[Fillable(['organization_id', 'email', 'role', 'token', 'expires_at'])]
class OrganizationInvitation extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Create a pending invitation for the given organization and email.
     */
    public static function createFor(Organization $organization, string $email, string $role = 'member'): self
    {
        $invitation = $organization->invitations()->create([
            'email' => Str::lower($email),
            'role' => $role,
            'token' => Str::random(64),
            'expires_at' => now()->addDays(7),
        ]);

        // Email the invitee the tokenised accept link. They may not have an
        // account yet, so notify the address on-demand.
        Notification::route('mail', $invitation->email)
            ->notify(new OrganizationInvitationNotification($invitation));

        return $invitation;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}

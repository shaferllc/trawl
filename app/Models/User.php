<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * API keys this user created. Ownership for billing lives on the organization;
     * this relation traces the creator.
     *
     * @return HasMany<ApiKey, $this>
     */
    public function apiKeys(): HasMany
    {
        return $this->hasMany(ApiKey::class);
    }

    /**
     * Usage events this user triggered as the actor.
     *
     * @return HasMany<UsageEvent, $this>
     */
    public function usageEvents(): HasMany
    {
        return $this->hasMany(UsageEvent::class);
    }

    /**
     * @return BelongsToMany<Organization, $this>
     */
    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'organization_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * The organization the user is currently acting within, resolved from the
     * session and persisted there. Falls back to the user's first organization.
     */
    public function currentOrganization(): ?Organization
    {
        $id = session('current_organization_id');

        if ($id) {
            $org = $this->organizations()->find($id);

            if ($org) {
                return $org;
            }
        }

        $first = $this->organizations()->first();

        if ($first) {
            session(['current_organization_id' => $first->id]);

            return $first;
        }

        return null;
    }

    /**
     * Number of free-plan organizations this user owns. Used to cap free-tier
     * farming — paid organizations are not counted.
     */
    public function ownedFreeOrganizationsCount(): int
    {
        return $this->organizations()
            ->wherePivot('role', 'owner')
            ->where('plan', 'free')
            ->count();
    }

    /**
     * Whether this user may create (or own) another free organization without
     * exceeding the anti-farming cap.
     */
    public function canOwnAnotherFreeOrganization(): bool
    {
        return $this->ownedFreeOrganizationsCount()
            < (int) config('trawl.anti_farming.max_free_organizations', 3);
    }

    /**
     * Switch the active organization for this user, if they belong to it.
     */
    public function switchOrganization(Organization $organization): void
    {
        if (! $this->organizations()->whereKey($organization->id)->exists()) {
            return;
        }

        session(['current_organization_id' => $organization->id]);
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }
}

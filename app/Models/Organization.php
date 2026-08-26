<?php

namespace App\Models;

use App\Notifications\UsageThresholdAlert;
use Carbon\CarbonInterface;
use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Laravel\Cashier\Billable;

#[Fillable(['name', 'slug', 'plan', 'logo_link_token', 'suspended_at', 'current_period_started_at', 'overage_limit', 'usage_alerts', 'usage_reported_credits'])]
class Organization extends Model
{
    /** @use HasFactory<OrganizationFactory> */
    use Billable, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'current_period_started_at' => 'datetime',
            'suspended_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'overage_limit' => 'integer',
            'usage_alerts' => 'array',
            'usage_reported_credits' => 'integer',
        ];
    }

    /**
     * Stripe customer email — the organization has no email of its own, so we
     * bill under the owner's address.
     */
    public function stripeEmail(): ?string
    {
        return $this->owner()?->email;
    }

    /**
     * Stripe customer name — use the organization's name on the customer record.
     */
    public function stripeName(): ?string
    {
        return $this->name;
    }

    protected static function booted(): void
    {
        static::creating(function (Organization $organization): void {
            if (blank($organization->slug)) {
                $organization->slug = static::uniqueSlug(Str::slug($organization->name) ?: 'org');
            }
        });
    }

    private static function uniqueSlug(string $base): string
    {
        $slug = $base;
        $tries = 0;

        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.Str::lower(Str::random(6));

            if (++$tries > 10) {
                $slug = $base.'-'.time();
                break;
            }
        }

        return $slug;
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'organization_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * @return HasMany<ApiKey, $this>
     */
    public function apiKeys(): HasMany
    {
        return $this->hasMany(ApiKey::class);
    }

    /**
     * @return HasMany<UsageEvent, $this>
     */
    public function usageEvents(): HasMany
    {
        return $this->hasMany(UsageEvent::class);
    }

    /**
     * @return HasMany<ApiJob, $this>
     */
    public function apiJobs(): HasMany
    {
        return $this->hasMany(ApiJob::class);
    }

    /**
     * @return HasMany<OrganizationInvitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(OrganizationInvitation::class);
    }

    public function isOwner(User $user): bool
    {
        return $this->users()->where('users.id', $user->id)->wherePivot('role', 'owner')->exists();
    }

    public function isAdmin(User $user): bool
    {
        return $this->users()->where('users.id', $user->id)->wherePivotIn('role', ['owner', 'admin'])->exists();
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    public function suspend(): void
    {
        $this->forceFill(['suspended_at' => now()])->save();
    }

    public function unsuspend(): void
    {
        $this->forceFill(['suspended_at' => null])->save();
    }

    /**
     * The organization's owner — the billable party we charge and alert.
     */
    public function owner(): ?User
    {
        return $this->users()->wherePivot('role', 'owner')->first();
    }

    /**
     * The resolved configuration for this organization's current plan.
     *
     * @return array<string, mixed>
     */
    public function planConfig(): array
    {
        $plans = config('plans.plans');

        return $plans[$this->plan] ?? $plans['free'];
    }

    /**
     * Credits granted to this organization each billing period.
     */
    public function creditsIncluded(): int
    {
        return (int) $this->planConfig()['credits'];
    }

    /**
     * Per-minute request ceiling for this organization's plan.
     */
    public function rateLimit(): int
    {
        return (int) $this->planConfig()['rate_limit'];
    }

    /**
     * The start of the organization's current billing period. Falls back to the
     * calendar month so usage still resets sensibly in keyless demo mode.
     */
    public function currentPeriodStart(): CarbonInterface
    {
        return $this->current_period_started_at ?? now()->startOfMonth();
    }

    /**
     * Credits consumed since the start of the current billing period.
     */
    public function creditsUsed(): int
    {
        return (int) $this->usageEvents()
            ->where('created_at', '>=', $this->currentPeriodStart())
            ->sum('credits');
    }

    /**
     * Credits still available this period within the plan allowance (never
     * negative). Does not include overage headroom.
     */
    public function creditsRemaining(): int
    {
        return max(0, $this->creditsIncluded() - $this->creditsUsed());
    }

    /**
     * Whether a charge of $credits is permitted: within the plan allowance, or —
     * when overage is enabled — within the plan allowance plus the overage
     * ceiling. Free plans (and live accounts without a card) hard-cap at the
     * allowance.
     */
    public function hasCreditsFor(int $credits): bool
    {
        $projected = $this->creditsUsed() + $credits;

        if ($projected <= $this->creditsIncluded()) {
            return true;
        }

        if (! $this->overageEnabled()) {
            return false;
        }

        return $projected <= $this->creditsIncluded() + $this->overageAllowance();
    }

    /**
     * The per-10k overage price for this plan, or null when the plan has none.
     */
    public function overagePricePer10k(): ?int
    {
        $price = $this->planConfig()['overage_per_10k'] ?? null;

        return $price === null ? null : (int) $price;
    }

    /**
     * Whether this organization may spend beyond its plan allowance. Free (and
     * any plan without overage pricing) cannot. When Stripe is live, overage is
     * card-gated; in keyless/demo mode it is always allowed so the flow can be
     * exercised without Stripe.
     */
    public function overageEnabled(): bool
    {
        if ($this->overagePricePer10k() === null) {
            return false;
        }

        if (! filled(config('cashier.secret'))) {
            return true;
        }

        return $this->hasPaymentMethod();
    }

    /**
     * The hard ceiling on overage credits beyond the plan allowance — a per-org
     * override, otherwise the plan default.
     */
    public function overageAllowance(): int
    {
        return (int) ($this->overage_limit ?? $this->planConfig()['overage_ceiling'] ?? 0);
    }

    /**
     * Credits consumed beyond the plan allowance this period.
     */
    public function overageCreditsUsed(): int
    {
        return max(0, $this->creditsUsed() - $this->creditsIncluded());
    }

    /**
     * The dollar cost of this period's overage so far.
     */
    public function overageCost(): float
    {
        $price = $this->overagePricePer10k();

        if ($price === null) {
            return 0.0;
        }

        return round($this->overageCreditsUsed() / 10_000 * $price, 2);
    }

    /**
     * Percentage of the plan allowance consumed this period.
     */
    public function usagePercent(): float
    {
        $included = $this->creditsIncluded();

        return $included > 0 ? round($this->creditsUsed() / $included * 100, 1) : 0.0;
    }

    /**
     * Whether the organization (the billable party) has a default payment
     * method on file.
     */
    public function hasPaymentMethod(): bool
    {
        return $this->hasDefaultPaymentMethod();
    }

    /**
     * The publishable token embedded in this org's Logo Link image URLs,
     * generated on first use.
     */
    public function logoLinkToken(): string
    {
        if (blank($this->logo_link_token)) {
            $this->forceFill(['logo_link_token' => 'pk_live_'.Str::lower(Str::random(32))])->save();
        }

        return (string) $this->logo_link_token;
    }

    /**
     * Logo Link requests included per period (separate from API credits).
     */
    public function logoLinkAllowance(): int
    {
        return (int) ($this->planConfig()['logo_link_requests'] ?? 0);
    }

    /**
     * Logo Link requests served this period.
     */
    public function logoLinkRequestsUsed(): int
    {
        return (int) $this->usageEvents()
            ->where('endpoint', 'logo_link')
            ->where('created_at', '>=', $this->currentPeriodStart())
            ->count();
    }

    /**
     * Logo Link requests still available this period (never negative).
     */
    public function logoLinkRemaining(): int
    {
        return max(0, $this->logoLinkAllowance() - $this->logoLinkRequestsUsed());
    }

    /**
     * Notify the owner when usage first crosses the 80% and 100% thresholds in
     * the current period. Each threshold fires at most once per period; the
     * fired set resets when the billing period rolls over.
     */
    public function checkUsageAlerts(): void
    {
        $owner = $this->owner();

        if (! $owner instanceof User) {
            return;
        }

        $period = $this->currentPeriodStart()->toIso8601String();
        $state = $this->usage_alerts ?? [];
        $periodChanged = ($state['period'] ?? null) !== $period;

        if ($periodChanged) {
            // New period: clear fired alerts and the Stripe-reported counter.
            $state = ['period' => $period, 'fired' => []];
            $this->usage_reported_credits = 0;
        }

        $fired = $state['fired'] ?? [];
        $percent = $this->usagePercent();
        $changed = $periodChanged;

        foreach ([80, 100] as $threshold) {
            if ($percent >= $threshold && ! in_array($threshold, $fired, true)) {
                $owner->notify(new UsageThresholdAlert($this, $threshold));
                $fired[] = $threshold;
                $changed = true;
            }
        }

        if ($changed) {
            $state['fired'] = $fired;
            $this->forceFill([
                'usage_alerts' => $state,
                'usage_reported_credits' => $this->usage_reported_credits,
            ])->save();
        }
    }
}

<?php

use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Billing')] class extends Component
{
    public bool $stripeEnabled = false;

    public function mount(): void
    {
        $this->stripeEnabled = filled(config('cashier.secret'));
    }

    /**
     * In keyless demo mode we just flip the plan locally so the whole app is
     * usable without Stripe. With real credentials this route is disabled in
     * favour of Stripe Checkout (see BillingController).
     */
    public function switchPlan(string $plan): void
    {
        abort_if($this->stripeEnabled, 403, 'Use Stripe Checkout when billing is live.');
        abort_unless(array_key_exists($plan, config('plans.plans')), 404);

        $user = Auth::user();
        $org = $user->currentOrganization();

        abort_unless($org->isAdmin($user), 403);

        $org->forceFill([
            'plan' => $plan,
            'current_period_started_at' => now(),
        ])->save();

        Flux::toast(text: 'Switched to the '.config("plans.plans.{$plan}.name").' plan.', variant: 'success');
    }

    /**
     * @return array<string, mixed>
     */
    public function with(): array
    {
        $org = auth()->user()->currentOrganization();

        return [
            'plans' => config('plans.plans'),
            'current' => $org->plan,
            'org' => $org,
        ];
    }
}; ?>

<div class="flex flex-col gap-6">
    <div>
        <flux:heading size="xl">Billing</flux:heading>
        <flux:subheading>Manage your plan and credit allowance.</flux:subheading>
    </div>

    @unless ($stripeEnabled)
        <flux:callout icon="information-circle" variant="secondary">
            <flux:callout.heading>Demo mode</flux:callout.heading>
            <flux:callout.text>
                Stripe isn't configured, so plan changes apply instantly without payment.
                Set <code>STRIPE_KEY</code>, <code>STRIPE_SECRET</code> and the plan price IDs to enable real checkout.
            </flux:callout.text>
        </flux:callout>
    @endunless

    {{-- Current-period usage, including overage spend beyond the included allowance. --}}
    <div class="rounded-2xl border border-zinc-200 p-6 dark:border-zinc-700">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <flux:heading size="lg">This period</flux:heading>
            <flux:text class="text-sm">{{ number_format($org->creditsUsed()) }} / {{ number_format($org->creditsIncluded()) }} credits ({{ $org->usagePercent() }}%)</flux:text>
        </div>

        <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700">
            <div @class([
                'h-full rounded-full',
                'bg-trawl-500' => $org->usagePercent() < 100,
                'bg-amber-500' => $org->usagePercent() >= 100,
            ]) style="width: {{ min(100, $org->usagePercent()) }}%"></div>
        </div>

        @if ($org->overageCreditsUsed() > 0)
            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-amber-50 px-4 py-3 text-sm dark:bg-amber-950/40">
                <span class="text-amber-700 dark:text-amber-300">
                    {{ number_format($org->overageCreditsUsed()) }} overage credits used
                    @if ($org->overagePricePer10k() !== null)
                        · ${{ $org->overagePricePer10k() }} per 10K
                    @endif
                </span>
                <span class="font-semibold text-amber-800 dark:text-amber-200">${{ number_format($org->overageCost(), 2) }} overage this period</span>
            </div>
        @elseif ($org->overageEnabled())
            <flux:text class="mt-3 text-xs">
                Overage enabled — usage beyond your allowance bills at ${{ $org->overagePricePer10k() }} per 10K credits, up to {{ number_format($org->overageAllowance()) }} extra.
            </flux:text>
        @endif
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        @foreach ($plans as $key => $plan)
            <div @class([
                'flex flex-col rounded-2xl border p-6',
                'border-trawl-500/60 ring-1 ring-trawl-500/30' => $key === $current,
                'border-zinc-200 dark:border-zinc-700' => $key !== $current,
            ])>
                <div class="flex items-center justify-between">
                    <flux:heading size="lg">{{ $plan['name'] }}</flux:heading>
                    @if ($key === $current)
                        <flux:badge size="sm" color="teal">Current</flux:badge>
                    @endif
                </div>
                <div class="mt-3 flex items-baseline gap-1">
                    <span class="text-3xl font-bold">{{ $plan['price_label'] }}</span>
                    @if ($plan['price'] > 0)<span class="text-sm text-zinc-500">/mo</span>@endif
                </div>
                <flux:text class="mt-1 text-sm">{{ number_format($plan['credits']) }} credits · {{ number_format($plan['rate_limit']) }} req/min</flux:text>

                <ul class="mt-5 flex-1 space-y-2 text-sm">
                    @foreach ($plan['features'] as $feature)
                        <li class="flex items-start gap-2">
                            <flux:icon icon="check" class="mt-0.5 size-4 shrink-0 text-trawl-500" />
                            <span>{{ $feature }}</span>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-6">
                    @if ($key === $current)
                        <flux:button variant="filled" class="w-full" disabled>Current plan</flux:button>
                    @elseif ($stripeEnabled && $plan['price'] > 0)
                        <flux:button :href="route('billing.checkout', ['plan' => $key])" variant="primary" class="w-full">
                            Upgrade to {{ $plan['name'] }}
                        </flux:button>
                    @else
                        <flux:button wire:click="switchPlan('{{ $key }}')" variant="primary" class="w-full">
                            Switch to {{ $plan['name'] }}
                        </flux:button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    @if ($stripeEnabled)
        <div>
            <flux:button :href="route('billing.portal')" variant="ghost" icon="arrow-top-right-on-square">
                Open billing portal
            </flux:button>
        </div>
    @endif
</div>

<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Cashier\Checkout;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;

class BillingController
{
    /**
     * Start a Stripe Checkout session for a paid plan. Only reachable when
     * Stripe credentials are configured; in demo mode the Livewire billing
     * page switches plans locally instead.
     */
    public function checkout(Request $request, string $plan): Checkout|RedirectResponse
    {
        abort_unless(filled(config('cashier.secret')), 404);

        $config = config("plans.plans.{$plan}");

        abort_if(! $config || blank($config['stripe_price']), 404, 'That plan is not available for checkout.');

        $organization = $request->user()->currentOrganization();

        abort_unless($organization && $organization->isAdmin($request->user()), 403);

        // The base plan price plus, when configured, the metered overage price so
        // usage beyond the included allowance is billed via Stripe Billing Meters.
        $prices = array_values(array_filter([
            $config['stripe_price'],
            $config['stripe_overage_price'] ?? null,
        ]));

        return $organization
            ->newSubscription('default', $prices)
            ->checkout([
                'success_url' => route('billing.success', ['plan' => $plan]),
                'cancel_url' => route('billing'),
            ]);
    }

    /**
     * Landing route after a successful checkout. Cashier's webhook is the
     * source of truth for subscription state; we optimistically reflect the
     * chosen plan so the dashboard updates immediately.
     */
    public function success(Request $request, string $plan): RedirectResponse
    {
        $org = $request->user()->currentOrganization();

        if ($org && array_key_exists($plan, config('plans.plans'))) {
            $org->forceFill([
                'plan' => $plan,
                'current_period_started_at' => now(),
            ])->save();
        }

        return redirect()->route('billing')->with('status', 'subscription-updated');
    }

    /**
     * Send the customer to the Stripe-hosted billing portal.
     */
    public function portal(Request $request): SymfonyRedirect
    {
        abort_unless(filled(config('cashier.secret')), 404);

        $organization = $request->user()->currentOrganization();

        abort_unless($organization && $organization->isAdmin($request->user()), 403);

        return $organization->redirectToBillingPortal(route('billing'));
    }
}

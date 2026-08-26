<?php

namespace App\Listeners;

use Laravel\Cashier\Cashier;
use Laravel\Cashier\Events\WebhookReceived;

class SyncPlanFromStripe
{
    /**
     * Mirror Stripe subscription state onto the organization's local plan column
     * so the dashboard, credit allowance and rate limit stay correct in live mode.
     */
    public function handle(WebhookReceived $event): void
    {
        $type = $event->payload['type'] ?? null;

        if (! in_array($type, ['customer.subscription.created', 'customer.subscription.updated', 'customer.subscription.deleted'], true)) {
            return;
        }

        $subscription = $event->payload['data']['object'] ?? [];
        $customerId = $subscription['customer'] ?? null;

        if (! $customerId) {
            return;
        }

        $organization = Cashier::findBillable($customerId);

        if (! $organization) {
            return;
        }

        $status = $subscription['status'] ?? null;
        $priceId = $this->planPriceId($subscription['items']['data'] ?? []);

        $plan = ($type === 'customer.subscription.deleted' || in_array($status, ['canceled', 'unpaid', 'incomplete_expired'], true))
            ? 'free'
            : $this->planForPrice($priceId);

        if ($plan === null) {
            return;
        }

        // Billing ownership lives on the organization — the Billable customer
        // resolved from the Stripe customer id is the organization itself.
        $organization->forceFill([
            'plan' => $plan,
            'current_period_started_at' => now(),
        ])->save();
    }

    /**
     * Pick the plan (base) price from a subscription's line items, ignoring the
     * metered overage price that may be attached alongside it.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    private function planPriceId(array $items): ?string
    {
        foreach ($items as $item) {
            $priceId = $item['price']['id'] ?? null;

            if ($priceId !== null && $this->planForPrice($priceId) !== null) {
                return $priceId;
            }
        }

        return $items[0]['price']['id'] ?? null;
    }

    private function planForPrice(?string $priceId): ?string
    {
        if (! $priceId) {
            return null;
        }

        foreach (config('plans.plans') as $key => $plan) {
            if (($plan['stripe_price'] ?? null) === $priceId) {
                return $key;
            }
        }

        return null;
    }
}

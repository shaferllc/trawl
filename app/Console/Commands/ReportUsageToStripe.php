<?php

namespace App\Console\Commands;

use App\Models\Organization;
use Illuminate\Console\Command;
use Laravel\Cashier\Cashier;

/**
 * Reports overage credits (usage beyond the plan allowance) to Stripe Billing
 * Meters as deltas since the last report. No-ops in keyless/demo mode, where
 * overage is tracked locally and never billed.
 */
class ReportUsageToStripe extends Command
{
    protected $signature = 'billing:report-usage';

    protected $description = 'Report overage credit usage to Stripe Billing Meters.';

    public function handle(): int
    {
        if (! filled(config('cashier.secret'))) {
            $this->info('Stripe is not configured — skipping meter reporting (keyless mode).');

            return self::SUCCESS;
        }

        $eventName = (string) config('plans.meter_event');
        $reported = 0;

        Organization::query()
            ->where('plan', '!=', 'free')
            ->each(function (Organization $organization) use ($eventName, &$reported): void {
                $overage = $organization->overageCreditsUsed();
                $delta = $overage - (int) $organization->usage_reported_credits;

                if ($delta <= 0) {
                    return;
                }

                if (blank($organization->stripe_id)) {
                    return;
                }

                Cashier::stripe()->billing->meterEvents->create([
                    'event_name' => $eventName,
                    'payload' => [
                        'value' => (string) $delta,
                        'stripe_customer_id' => $organization->stripe_id,
                    ],
                ]);

                $organization->forceFill(['usage_reported_credits' => $overage])->save();
                $reported++;
            });

        $this->info("Reported overage for {$reported} organization(s).");

        return self::SUCCESS;
    }
}

<?php

namespace App\Actions;

use App\Models\ApiKey;
use App\Models\Organization;
use App\Models\UsageEvent;
use App\Models\User;

class MeterCredits
{
    /**
     * Record a billed API call against the organization's current period. The
     * actor (the user who triggered the call) and key are recorded for tracing.
     *
     * @param  array<string, mixed>  $meta
     */
    public function record(
        Organization $organization,
        ?User $actor,
        ?ApiKey $apiKey,
        string $endpoint,
        int $credits,
        int $status = 200,
        ?string $target = null,
        array $meta = [],
    ): UsageEvent {
        $event = UsageEvent::create([
            'organization_id' => $organization->id,
            'user_id' => $actor?->id,
            'api_key_id' => $apiKey?->id,
            'endpoint' => $endpoint,
            'credits' => $credits,
            'status' => $status,
            'target' => $target,
            'meta' => $meta ?: null,
        ]);

        // Fire 80% / 100% usage alerts if this call crossed a threshold.
        $organization->checkUsageAlerts();

        return $event;
    }
}

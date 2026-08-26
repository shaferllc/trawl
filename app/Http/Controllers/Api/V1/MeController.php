<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MeController
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $organization = $request->attributes->get('organization');

        abort_unless($organization instanceof Organization, 401);

        $plan = $organization->planConfig();

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'organization' => [
                    'id' => $organization->id,
                    'name' => $organization->name,
                ],
                'plan' => [
                    'key' => $organization->plan,
                    'name' => $plan['name'],
                    'rate_limit_per_minute' => $organization->rateLimit(),
                ],
                'credits' => [
                    'included' => $organization->creditsIncluded(),
                    'used' => $organization->creditsUsed(),
                    'remaining' => $organization->creditsRemaining(),
                    'period_started_at' => $organization->currentPeriodStart()->toIso8601String(),
                ],
                'overage' => [
                    'enabled' => $organization->overageEnabled(),
                    'credits_used' => $organization->overageCreditsUsed(),
                    'ceiling' => $organization->overageAllowance(),
                    'price_per_10k' => $organization->overagePricePer10k(),
                    'cost' => $organization->overageCost(),
                ],
                'logo_link' => [
                    'token' => $organization->logoLinkToken(),
                    'included' => $organization->logoLinkAllowance(),
                    'used' => $organization->logoLinkRequestsUsed(),
                    'remaining' => $organization->logoLinkRemaining(),
                ],
            ],
        ]);
    }
}

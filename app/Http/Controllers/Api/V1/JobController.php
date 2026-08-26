<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\ApiJob;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Status + result lookup for queued API jobs. Scoped to the caller's
 * organization so one org can never read another's job. Free (0 credits).
 */
class JobController extends ApiController
{
    public function __invoke(Request $request, string $id): JsonResponse
    {
        $organization = $request->attributes->get('organization');

        $job = $organization instanceof Organization
            ? $organization->apiJobs()->find($id)
            : null;

        if (! $job instanceof ApiJob) {
            return $this->error('not_found', 'No job found with that id.', 404);
        }

        $payload = [
            'job_id' => $job->id,
            'status' => $job->status,
            'endpoint' => $job->endpoint,
            'created_at' => $job->created_at?->toIso8601String(),
            'finished_at' => $job->finished_at?->toIso8601String(),
        ];

        if ($job->status === ApiJob::STATUS_SUCCEEDED) {
            $payload['result'] = $job->result;
        }

        if ($job->status === ApiJob::STATUS_FAILED) {
            $payload['error'] = $job->error;
        }

        return response()->json([
            'data' => $payload,
            'credits' => [
                'cost' => 0,
                'remaining' => $organization->creditsRemaining(),
            ],
        ]);
    }
}

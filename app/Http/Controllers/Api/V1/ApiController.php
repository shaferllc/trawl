<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\MeterCredits;
use App\Exceptions\EgressException;
use App\Jobs\ProcessApiJob;
use App\Models\ApiJob;
use App\Models\ApiKey;
use App\Models\Organization;
use App\Models\User;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Throwable;

abstract class ApiController
{
    public function __construct(protected readonly MeterCredits $meter) {}

    /**
     * Run a metered endpoint: gate on the caller's credit balance, execute the
     * work, bill on success, and wrap failures in a consistent JSON envelope.
     * Only successful calls consume credits.
     *
     * @param  Closure(): array<string, mixed>  $work
     */
    protected function metered(Request $request, string $endpoint, ?string $target, Closure $work): JsonResponse
    {
        return $this->maybeIdempotent(
            $request,
            $endpoint,
            fn (): JsonResponse => $this->runMetered($request, $endpoint, $target, $work),
        );
    }

    /**
     * The actual metered work, wrapped by {@see metered()} for idempotency.
     *
     * @param  Closure(): array<string, mixed>  $work
     */
    private function runMetered(Request $request, string $endpoint, ?string $target, Closure $work): JsonResponse
    {
        $actor = $request->user();
        $apiKey = $request->attributes->get('api_key');
        $organization = $request->attributes->get('organization');
        $cost = (int) config("plans.credit_costs.{$endpoint}");

        if (! $organization instanceof Organization || ! $organization->hasCreditsFor($cost)) {
            return $this->error(
                'insufficient_credits',
                'You have used all credits included in your plan for this period. Upgrade or wait for the next period.',
                402,
            );
        }

        $cacheKey = $this->resultCacheKey($endpoint, $request);
        $cacheEnabled = (bool) config('trawl.result_cache.enabled');
        $useCache = $cacheEnabled && $request->boolean('cache', true);
        $cached = false;

        try {
            if ($useCache && Cache::has($cacheKey)) {
                $data = Cache::get($cacheKey);
                $cached = true;
            } else {
                $data = $work();

                if ($cacheEnabled) {
                    Cache::put($cacheKey, $data, (int) config('trawl.result_cache.ttl'));
                }
            }
        } catch (EgressException $e) {
            return $this->error('invalid_url', $e->getMessage(), 422);
        } catch (RuntimeException $e) {
            return $this->error('upstream_error', $e->getMessage(), 502);
        } catch (Throwable $e) {
            report($e);

            return $this->error('internal_error', 'Something went wrong handling your request.', 500);
        }

        // Cache hits still bill — we sell the result, not the fetch.
        $this->meter->record(
            organization: $organization,
            actor: $actor instanceof User ? $actor : null,
            apiKey: $apiKey instanceof ApiKey ? $apiKey : null,
            endpoint: $endpoint,
            credits: $cost,
            target: $target,
        );

        return response()->json([
            'data' => $data,
            'credits' => [
                'cost' => $cost,
                'remaining' => $organization->fresh()->creditsRemaining(),
                'cached' => $cached,
            ],
        ]);
    }

    /**
     * A stable cache key for an endpoint result, derived from the endpoint and a
     * canonical (recursively key-sorted) view of the request options. Control
     * inputs that don't change the result are excluded. Results are not
     * org-scoped: the same URL+options yields the same answer for everyone.
     */
    private function resultCacheKey(string $endpoint, Request $request): string
    {
        return 'trawl:result:'.$endpoint.':'.$this->requestHash($request);
    }

    /**
     * A stable hash of the request's options (control inputs excluded), used as
     * both the result-cache key and the idempotency request fingerprint.
     */
    private function requestHash(Request $request): string
    {
        $params = $request->all();
        unset($params['cache'], $params['callback_url']);

        $this->ksortRecursive($params);

        return sha1((string) json_encode($params));
    }

    /**
     * @param  array<mixed>  $array
     */
    private function ksortRecursive(array &$array): void
    {
        foreach ($array as &$value) {
            if (is_array($value)) {
                $this->ksortRecursive($value);
            }
        }

        ksort($array);
    }

    /**
     * Wrap a billed response in idempotency handling. With an "Idempotency-Key"
     * header, the first response is stored and replayed verbatim (no re-run, no
     * re-bill) for repeats within the dedupe window; reusing the key with a
     * different body is a 422 conflict. Only non-error responses are stored, so
     * failures remain retryable.
     *
     * @param  Closure(): JsonResponse  $produce
     */
    private function maybeIdempotent(Request $request, string $endpoint, Closure $produce): JsonResponse
    {
        $key = trim((string) $request->header('Idempotency-Key'));

        if ($key === '' || ! config('trawl.idempotency.enabled')) {
            return $produce();
        }

        $organization = $request->attributes->get('organization');
        $orgId = $organization instanceof Organization ? $organization->id : 'none';
        $cacheKey = 'trawl:idem:'.sha1($orgId.'|'.$endpoint.'|'.$key);
        $fingerprint = $this->requestHash($request);

        $replay = function () use ($cacheKey, $fingerprint): ?JsonResponse {
            $stored = Cache::get($cacheKey);

            if (! $stored) {
                return null;
            }

            if (($stored['fingerprint'] ?? null) !== $fingerprint) {
                return $this->error(
                    'idempotency_conflict',
                    'This Idempotency-Key was already used with a different request.',
                    422,
                );
            }

            return response()->json($stored['body'], $stored['status'])
                ->header('Idempotency-Replayed', 'true');
        };

        if ($hit = $replay()) {
            return $hit;
        }

        $lock = Cache::lock($cacheKey.':lock', 30);
        $lock->block(10);

        try {
            // Another request with the same key may have completed while we waited.
            if ($hit = $replay()) {
                return $hit;
            }

            $response = $produce();

            if ($response->getStatusCode() < 400) {
                Cache::put($cacheKey, [
                    'status' => $response->getStatusCode(),
                    'body' => $response->getData(true),
                    'fingerprint' => $fingerprint,
                ], (int) config('trawl.idempotency.ttl'));
            }

            return $response;
        } finally {
            $lock->release();
        }
    }

    /**
     * Enqueue a long-running metered endpoint as a background job. Gates on the
     * caller's credit balance up front, records an ApiJob, dispatches it, and
     * returns 202 with a job id to poll via GET /v1/jobs/{id}. Credits are only
     * billed when the job succeeds (see ProcessApiJob).
     *
     * @param  array<string, mixed>  $params
     */
    protected function meteredAsync(Request $request, string $endpoint, ?string $target, array $params): JsonResponse
    {
        return $this->maybeIdempotent(
            $request,
            $endpoint,
            fn (): JsonResponse => $this->runMeteredAsync($request, $endpoint, $target, $params),
        );
    }

    /**
     * The actual enqueue work, wrapped by {@see meteredAsync()} for idempotency.
     *
     * @param  array<string, mixed>  $params
     */
    private function runMeteredAsync(Request $request, string $endpoint, ?string $target, array $params): JsonResponse
    {
        $actor = $request->user();
        $apiKey = $request->attributes->get('api_key');
        $organization = $request->attributes->get('organization');
        $cost = (int) config("plans.credit_costs.{$endpoint}");

        if (! $organization instanceof Organization || ! $organization->hasCreditsFor($cost)) {
            return $this->error(
                'insufficient_credits',
                'You have used all credits included in your plan for this period. Upgrade or wait for the next period.',
                402,
            );
        }

        $job = ApiJob::create([
            'organization_id' => $organization->id,
            'api_key_id' => $apiKey instanceof ApiKey ? $apiKey->id : null,
            'user_id' => $actor instanceof User ? $actor->id : null,
            'endpoint' => $endpoint,
            'status' => ApiJob::STATUS_QUEUED,
            'credits' => $cost,
            'target' => $target,
            'params' => $params,
            'callback_url' => $params['callback_url'] ?? null,
        ]);

        ProcessApiJob::dispatch($job->id);

        return response()->json([
            'data' => [
                'job_id' => $job->id,
                'status' => ApiJob::STATUS_QUEUED,
            ],
        ], 202);
    }

    /**
     * A consistent JSON error envelope: {"error": {"code", "message"}}.
     */
    protected function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ], $status);
    }
}

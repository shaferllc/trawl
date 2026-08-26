<?php

namespace App\Jobs;

use App\Actions\MeterCredits;
use App\Exceptions\EgressException;
use App\Models\ApiJob;
use App\Services\CrawlService;
use App\Support\SafeHttp;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;
use Throwable;

/**
 * Executes a queued, metered API call recorded as an ApiJob. Mirrors the
 * try/catch contract of ApiController::metered: credits are billed via
 * MeterCredits only when the work succeeds, and the result (or error) is
 * persisted back onto the ApiJob for later retrieval via GET /v1/jobs/{id}.
 */
class ProcessApiJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(public readonly string $jobId) {}

    public function handle(MeterCredits $meter): void
    {
        $job = ApiJob::find($this->jobId);

        if (! $job || $job->isFinished()) {
            return;
        }

        $job->update(['status' => ApiJob::STATUS_PROCESSING]);

        try {
            $data = $this->run($job);
        } catch (EgressException $e) {
            $this->fail($job, $e->getMessage());

            return;
        } catch (RuntimeException $e) {
            $this->fail($job, $e->getMessage());

            return;
        } catch (Throwable $e) {
            report($e);
            $this->fail($job, 'Something went wrong handling your request.');

            return;
        }

        $meter->record(
            organization: $job->organization,
            actor: $job->user,
            apiKey: $job->apiKey,
            endpoint: $job->endpoint,
            credits: $job->credits,
            target: $job->target,
        );

        $job->update([
            'status' => ApiJob::STATUS_SUCCEEDED,
            'result' => $data,
            'finished_at' => now(),
        ]);

        $this->fireCallback($job);
    }

    /**
     * Dispatch to the service backing the job's endpoint.
     *
     * @return array<string, mixed>
     */
    private function run(ApiJob $job): array
    {
        $params = $job->params ?? [];

        return match ($job->endpoint) {
            'crawl' => app(CrawlService::class)->crawl(
                (string) ($params['url'] ?? ''),
                (int) ($params['max_pages'] ?? CrawlService::DEFAULT_PAGES),
            ),
            default => throw new RuntimeException("Unsupported async endpoint: {$job->endpoint}"),
        };
    }

    private function fail(ApiJob $job, string $message): void
    {
        $job->update([
            'status' => ApiJob::STATUS_FAILED,
            'error' => $message,
            'finished_at' => now(),
        ]);

        $this->fireCallback($job);
    }

    /**
     * Notify the caller's webhook, if one was supplied, that the job finished.
     * Best-effort: a failing callback never fails the job.
     */
    private function fireCallback(ApiJob $job): void
    {
        if (blank($job->callback_url)) {
            return;
        }

        try {
            SafeHttp::postJson($job->callback_url, [
                'job_id' => $job->id,
                'status' => $job->status,
                'endpoint' => $job->endpoint,
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}

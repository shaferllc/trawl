<?php

use App\Jobs\ProcessApiJob;
use App\Models\ApiJob;
use App\Models\UsageEvent;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

it('accepts a crawl, returns a job id and dispatches the job', function () {
    Queue::fake();

    [, $token] = userWithApiKey('pro');

    $jobId = $this->withToken($token)
        ->postJson('/v1/crawl', ['url' => 'https://site.test'])
        ->assertStatus(202)
        ->assertJsonPath('data.status', 'queued')
        ->json('data.job_id');

    expect(ApiJob::find($jobId))->not->toBeNull()
        ->and(ApiJob::find($jobId)->status)->toBe('queued');

    Queue::assertPushed(ProcessApiJob::class);

    // Nothing is billed at enqueue time — only on success.
    expect(UsageEvent::where('endpoint', 'crawl')->count())->toBe(0);
});

it('bills exactly once when the crawl job succeeds', function () {
    Http::fake([
        'site.test' => Http::response('<html><head><title>Home</title></head><body><h1>Home</h1></body></html>'),
        '*' => Http::response('<html><body>other</body></html>'),
    ]);

    [$user, $token] = userWithApiKey('pro');

    $jobId = $this->withToken($token)
        ->postJson('/v1/crawl', ['url' => 'https://site.test', 'max_pages' => 1])
        ->assertStatus(202)
        ->json('data.job_id');

    $this->withToken($token)
        ->getJson("/v1/jobs/{$jobId}")
        ->assertOk()
        ->assertJsonPath('data.status', 'succeeded');

    expect(UsageEvent::where('endpoint', 'crawl')->where('organization_id', $user->currentOrganization()->id)->sum('credits'))
        ->toBe(5);
});

it('does not bill when the crawl job fails', function () {
    Http::fake(['*' => Http::response('upstream is down', 500)]);

    [, $token] = userWithApiKey('pro');

    $jobId = $this->withToken($token)
        ->postJson('/v1/crawl', ['url' => 'https://fail.test'])
        ->assertStatus(202)
        ->json('data.job_id');

    $this->withToken($token)
        ->getJson("/v1/jobs/{$jobId}")
        ->assertOk()
        ->assertJsonPath('data.status', 'failed');

    expect(UsageEvent::where('endpoint', 'crawl')->count())->toBe(0);
});

it('fires the webhook callback when the job finishes', function () {
    Http::fake([
        'site.test' => Http::response('<html><head><title>Home</title></head><body><h1>Home</h1></body></html>'),
        'hooks.test/*' => Http::response('', 200),
        '*' => Http::response('<html><body>other</body></html>'),
    ]);

    [, $token] = userWithApiKey('pro');

    $this->withToken($token)
        ->postJson('/v1/crawl', [
            'url' => 'https://site.test',
            'max_pages' => 1,
            'callback_url' => 'https://hooks.test/done',
        ])
        ->assertStatus(202);

    Http::assertSent(fn ($request) => $request->url() === 'https://hooks.test/done'
        && $request['status'] === 'succeeded');
});

it('cannot read a job belonging to another organization', function () {
    Http::fake([
        'site.test' => Http::response('<html><head><title>Home</title></head><body><h1>Home</h1></body></html>'),
        '*' => Http::response('<html><body>other</body></html>'),
    ]);

    [, $ownerToken] = userWithApiKey('pro');

    $jobId = $this->withToken($ownerToken)
        ->postJson('/v1/crawl', ['url' => 'https://site.test', 'max_pages' => 1])
        ->assertStatus(202)
        ->json('data.job_id');

    // A second, unrelated organization must not see the first org's job.
    [, $otherToken] = userWithApiKey('pro');

    $this->withToken($otherToken)
        ->getJson("/v1/jobs/{$jobId}")
        ->assertStatus(404)
        ->assertJsonPath('error.code', 'not_found');
});

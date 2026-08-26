<?php

use App\Models\Organization;
use App\Models\UsageEvent;
use App\Models\User;
use App\Notifications\UsageThresholdAlert;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

function seedUsage(Organization $org, User $user, int $credits): void
{
    UsageEvent::create([
        'organization_id' => $org->id,
        'user_id' => $user->id,
        'endpoint' => 'scrape',
        'credits' => $credits,
    ]);
}

it('alerts the owner at 80% and 100%, once each', function () {
    Notification::fake();
    Http::fake(['*' => Http::response('<html><body>ok</body></html>')]);

    [$user, $token] = userWithApiKey('pro');
    $org = $user->currentOrganization();
    $included = $org->creditsIncluded();

    // Cross 80%, then a metered call triggers the alert check.
    seedUsage($org, $user, (int) ($included * 0.8));
    $this->withToken($token)->postJson('/v1/scrape', ['url' => 'https://e.com'])->assertOk();

    // Cross 100%.
    seedUsage($org, $user, (int) ($included * 0.2));
    $this->withToken($token)->postJson('/v1/scrape', ['url' => 'https://e.com'])->assertOk();

    // Further usage must not re-fire either threshold.
    $this->withToken($token)->postJson('/v1/scrape', ['url' => 'https://e.com'])->assertOk();

    Notification::assertSentToTimes($user, UsageThresholdAlert::class, 2);
    Notification::assertSentTo($user, UsageThresholdAlert::class, fn ($n) => $n->threshold === 80);
    Notification::assertSentTo($user, UsageThresholdAlert::class, fn ($n) => $n->threshold === 100);
});

it('does not alert a free plan owner below 80%', function () {
    Notification::fake();
    Http::fake(['*' => Http::response('<html><body>ok</body></html>')]);

    [$user, $token] = userWithApiKey('free');

    $this->withToken($token)->postJson('/v1/scrape', ['url' => 'https://e.com'])->assertOk();

    Notification::assertNothingSent();
});

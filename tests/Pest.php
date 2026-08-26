<?php

use App\Models\ApiKey;
use App\Models\Organization;
use App\Models\User;
use App\Support\EgressGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Unit');

/*
|--------------------------------------------------------------------------
| Egress guard
|--------------------------------------------------------------------------
| Test fixtures use non-resolving hosts (example.com, brand.test, …). Stub the
| guard's DNS resolver to a public IP so HTTP-faked requests pass the SSRF
| check; tests that exercise the guard itself override this per-test.
*/

pest()->beforeEach(function () {
    EgressGuard::resolveUsing(fn (): array => ['93.184.216.34']);
})->in('Feature', 'Unit');

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
*/

/**
 * Create a verified user who owns an organization on the given plan, plus a
 * fresh API key for that organization. Returns the user and the plaintext token;
 * the organization is reachable via $user->currentOrganization().
 *
 * @return array{0: User, 1: string}
 */
function userWithApiKey(string $plan = 'free'): array
{
    $user = orgUser($plan);
    [, $plaintext] = ApiKey::issue($user->currentOrganization(), $user, 'test');

    return [$user, $plaintext];
}

/**
 * Create a verified user who owns a fresh organization on the given plan, and
 * set it as the current organization for the session.
 */
function orgUser(string $plan = 'free'): User
{
    $user = User::factory()->create();
    $organization = Organization::factory()->plan($plan)->create();
    $organization->users()->attach($user, ['role' => 'owner']);

    session(['current_organization_id' => $organization->id]);

    return $user;
}

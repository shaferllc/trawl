<?php

use App\Exceptions\EgressException;
use App\Support\EgressGuard;
use Illuminate\Support\Facades\Http;

it('blocks a denied domain through the API', function () {
    config(['trawl.denied_domains' => ['blocked.test']]);
    Http::fake(['*' => Http::response('<html><body>ok</body></html>')]);

    [, $token] = userWithApiKey();

    $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'https://blocked.test/page'])
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'invalid_url');

    // The fetch never went out.
    Http::assertNothingSent();
});

it('blocks subdomains of a denied domain too', function () {
    config(['trawl.denied_domains' => ['blocked.test']]);

    expect(fn () => EgressGuard::assertAllowed('https://api.blocked.test/'))
        ->toThrow(EgressException::class);
});

it('allows non-denied domains', function () {
    config(['trawl.denied_domains' => ['blocked.test']]);

    EgressGuard::assertAllowed('https://example.com/');

    expect(true)->toBeTrue();
});

it('rejects API calls from a suspended organization with 403', function () {
    [$user, $token] = userWithApiKey('pro');
    $user->currentOrganization()->suspend();

    $this->withToken($token)
        ->postJson('/v1/scrape', ['url' => 'https://example.com'])
        ->assertStatus(403)
        ->assertJsonPath('error.code', 'organization_suspended');
});

it('serves the acceptable use policy page', function () {
    $this->get('/aup')
        ->assertOk()
        ->assertSee('Acceptable Use Policy')
        ->assertSee('abuse@trawl.dev');
});

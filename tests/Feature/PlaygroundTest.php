<?php

use App\Models\UsageEvent;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

it('renders the playground for an authenticated user', function () {
    $this->actingAs(orgUser());

    $this->get(route('playground'))->assertOk()->assertSee('Playground');
});

it('runs a scrape from the playground and debits credits', function () {
    Http::fake(['example.com' => Http::response('<html><head><title>Hi</title></head><body><p>Body text here.</p></body></html>')]);

    $user = orgUser('pro');
    $this->actingAs($user);

    Livewire::test('pages::playground')
        ->set('tool', 'scrape')
        ->set('url', 'https://example.com')
        ->call('run')
        ->assertSet('error', null)
        ->assertSet('result.data.title', 'Hi')
        ->assertSet('result.credits.cost', 1);

    $org = $user->currentOrganization();
    expect(UsageEvent::where('organization_id', $org->id)->where('endpoint', 'scrape')->count())->toBe(1);
});

it('surfaces an upstream error without billing', function () {
    Http::fake(['*' => Http::response('down', 500)]);

    $user = orgUser('pro');
    $this->actingAs($user);

    Livewire::test('pages::playground')
        ->set('tool', 'scrape')
        ->call('run')
        ->assertSet('result', null)
        ->assertSet('error', fn ($v) => filled($v));

    expect($user->currentOrganization()->creditsUsed())->toBe(0);
});

it('runs a company colors tool and debits ten credits', function () {
    Http::fake(['acme.com' => Http::response('<html><head><meta name="theme-color" content="#abc123"></head><body></body></html>')]);

    $user = orgUser('pro');
    $this->actingAs($user);

    Livewire::test('pages::playground')
        ->set('tool', 'company.colors')
        ->set('domain', 'acme.com')
        ->call('run')
        ->assertSet('error', null)
        ->assertSet('result.data.theme_color', '#abc123')
        ->assertSet('result.credits.cost', 10);

    $org = $user->currentOrganization();
    expect(UsageEvent::where('organization_id', $org->id)->where('endpoint', 'company.colors')->count())->toBe(1);
});

it('runs a screenshot tool without an upstream fetch', function () {
    $this->actingAs(orgUser('pro'));

    Livewire::test('pages::playground')
        ->set('tool', 'screenshot')
        ->set('url', 'https://example.com')
        ->call('run')
        ->assertSet('error', null)
        ->assertSet('result.data.provider', 'mshots')
        ->assertSet('result.credits.cost', 1);
});

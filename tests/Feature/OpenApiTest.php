<?php

use Illuminate\Support\Facades\Route;

it('serves a valid OpenAPI 3.1 document', function () {
    $spec = $this->getJson('/openapi.json')
        ->assertOk()
        ->assertJsonPath('openapi', '3.1.0')
        ->assertJsonPath('info.title', 'Trawl API')
        ->assertJsonPath('components.securitySchemes.bearerAuth.scheme', 'bearer')
        ->json();

    // Core paths are present.
    expect($spec['paths'])->toHaveKeys([
        '/v1/scrape', '/v1/crawl', '/v1/jobs/{id}', '/v1/me', '/logo/{domain}',
    ]);

    // Credit cost is carried as an extension and matches config.
    expect($spec['paths']['/v1/scrape']['post']['x-credit-cost'])->toBe(config('plans.credit_costs.scrape'))
        ->and($spec['paths']['/v1/brand']['post']['x-credit-cost'])->toBe(config('plans.credit_costs.brand'));

    // Async crawl documents a 202; the public logo link documents a 302 and no auth.
    expect($spec['paths']['/v1/crawl']['post']['responses'])->toHaveKey('202')
        ->and($spec['paths']['/logo/{domain}']['get']['responses'])->toHaveKey('302')
        ->and($spec['paths']['/logo/{domain}']['get'])->not->toHaveKey('security');

    // Templated paths declare their path parameters.
    $jobParams = collect($spec['paths']['/v1/jobs/{id}']['get']['parameters'])->pluck('name');
    expect($jobParams)->toContain('id');
});

it('documents every v1 API route', function () {
    $spec = $this->getJson('/openapi.json')->json();
    $documented = array_keys($spec['paths']);

    $routePaths = collect(Route::getRoutes())
        ->filter(fn ($route) => str_starts_with((string) $route->getName(), 'api.v1.'))
        ->map(fn ($route) => '/'.ltrim($route->uri(), '/'))
        ->unique()
        ->values();

    foreach ($routePaths as $path) {
        expect($documented)->toContain($path);
    }
});

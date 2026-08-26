<?php

use App\Services\ClassificationService;

it('maps keywords to naics codes heuristically', function () {
    $service = app(ClassificationService::class);

    $software = $service->classify('Acme Software Inc', 'naics');
    expect($software['code'])->toBe('511210')
        ->and($software['demo'])->toBeTrue()
        ->and($software['confidence'])->toBeGreaterThan(0.0);

    $restaurant = $service->classify('Joe Restaurant', 'naics');
    expect($restaurant['code'])->toBe('722511');
});

it('maps keywords to sic codes heuristically', function () {
    $service = app(ClassificationService::class);

    expect($service->classify('Acme Software Inc', 'sic')['code'])->toBe('7372')
        ->and($service->classify('First National Bank', 'sic')['code'])->toBe('6021');
});

it('falls back to a generic code when nothing matches', function () {
    $service = app(ClassificationService::class);

    $result = $service->classify('Zzz Qqq Xyz', 'naics');

    expect($result['code'])->toBe('541990')
        ->and($result['confidence'])->toBeLessThan(0.5);
});

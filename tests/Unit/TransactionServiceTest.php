<?php

use App\Services\TransactionService;

dataset('descriptors', [
    ['SQ *BLUE BOTTLE COFFEE OAKLAND CA', 'Blue Bottle Coffee'],
    ['TST* THE LOCAL DINER 555-123-4567', 'The Local Diner'],
    ['PAYPAL *SPOTIFY USA', 'Spotify Usa'],
    ['AMZN MKTP US*2A4B5', 'Us'],
    ['STRIPE *ACME INC', 'Acme Inc'],
]);

it('cleans real-world processor descriptors', function (string $descriptor, string $expected) {
    $service = app(TransactionService::class);

    expect($service->clean($descriptor))->toBe($expected);
})->with('descriptors');

it('produces a guessed domain slug from the merchant', function () {
    Http::fake(['*' => Http::response('', 404)]);

    $result = app(TransactionService::class)->identify('SQ *BLUE BOTTLE COFFEE SF CA');

    expect($result['guessed_domain'])->toBe('bluebottlecoffee.com')
        ->and($result['brand'])->toBeNull()
        ->and($result['descriptor'])->toBe('SQ *BLUE BOTTLE COFFEE SF CA');
});

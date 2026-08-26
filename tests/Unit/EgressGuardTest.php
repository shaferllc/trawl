<?php

use App\Exceptions\EgressException;
use App\Support\EgressGuard;

afterEach(fn () => EgressGuard::resolveUsing(null));

it('allows a public host', function () {
    EgressGuard::resolveUsing(fn () => ['93.184.216.34']);

    EgressGuard::assertAllowed('https://example.com/page');

    expect(true)->toBeTrue();
});

it('allows a public IP literal', function () {
    EgressGuard::assertAllowed('https://93.184.216.34/');

    expect(true)->toBeTrue();
});

it('rejects non-http(s) schemes', function () {
    EgressGuard::assertAllowed('file:///etc/passwd');
})->throws(EgressException::class);

it('blocks loopback, private, reserved and metadata addresses', function (string $url) {
    EgressGuard::assertAllowed($url);
})->with([
    'loopback v4' => 'http://127.0.0.1/',
    'private 10' => 'http://10.0.0.1/',
    'private 192' => 'http://192.168.1.1/',
    'private 172' => 'http://172.16.5.4/',
    'metadata' => 'http://169.254.169.254/latest/meta-data/',
    'loopback v6' => 'http://[::1]/',
])->throws(EgressException::class);

it('blocks a hostname that resolves to a private address', function () {
    EgressGuard::resolveUsing(fn () => ['10.1.2.3']);

    EgressGuard::assertAllowed('https://internal.corp.test/');
})->throws(EgressException::class);

it('blocks a hostname that fails to resolve', function () {
    EgressGuard::resolveUsing(fn () => []);

    EgressGuard::assertAllowed('https://does-not-exist.test/');
})->throws(EgressException::class);

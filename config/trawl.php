<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Result cache
    |--------------------------------------------------------------------------
    |
    | Successful endpoint results are cached keyed by endpoint + request options
    | (URL, format, render, …) for a short TTL. Cache hits still bill credits —
    | we sell the result, not the fetch. Callers can pass "cache": false to
    | bypass a cached entry and force a fresh fetch (which then refreshes it).
    |
    */

    'result_cache' => [
        'enabled' => env('RESULT_CACHE_ENABLED', true),
        'ttl' => (int) env('RESULT_CACHE_TTL', 300),
    ],

    /*
    |--------------------------------------------------------------------------
    | Idempotency
    |--------------------------------------------------------------------------
    |
    | When a billed request carries an "Idempotency-Key" header, its response is
    | stored and replayed (without re-running work or re-billing) for any repeat
    | within the dedupe window. Reusing a key with a different body is a 422.
    |
    */

    'idempotency' => [
        'enabled' => env('IDEMPOTENCY_ENABLED', true),
        'ttl' => (int) env('IDEMPOTENCY_TTL', 86_400),
    ],

    /*
    |--------------------------------------------------------------------------
    | Denied domains (AUP enforcement)
    |--------------------------------------------------------------------------
    |
    | Hosts the egress guard refuses to fetch — a domain here also blocks all of
    | its subdomains. Comma-separated in DENIED_DOMAINS (e.g. "evil.com,bad.test").
    |
    */

    'denied_domains' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('DENIED_DOMAINS', '')),
    ))),

    /*
    |--------------------------------------------------------------------------
    | Anti-farming
    |--------------------------------------------------------------------------
    |
    | Guards against free-tier abuse. Registration rejects disposable/throwaway
    | email domains, and a single user may own at most "max_free_organizations"
    | organizations on the free plan (paid orgs are uncapped). Extra disposable
    | domains can be supplied via DISPOSABLE_EMAIL_DOMAINS (comma-separated).
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Admin
    |--------------------------------------------------------------------------
    |
    | Email addresses granted access to the internal admin area (org suspension,
    | denylist review). Comma-separated in ADMIN_EMAILS.
    |
    */

    'admin_emails' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('ADMIN_EMAILS', '')),
    ))),

    /*
    |--------------------------------------------------------------------------
    | Deprecations (Sunset policy)
    |--------------------------------------------------------------------------
    |
    | Map an API route name (e.g. "api.v1.jsonld") to the date it will stop
    | working. Responses for that route carry RFC 8594 "Sunset" and
    | "Deprecation" headers so integrators get advance, machine-readable notice.
    |
    */

    'deprecations' => [
        // 'api.v1.example' => '2026-12-31',
    ],

    'anti_farming' => [
        'max_free_organizations' => (int) env('MAX_FREE_ORGANIZATIONS', 3),
        'disposable_email_domains' => array_values(array_unique(array_filter(array_merge(
            [
                'mailinator.com',
                'guerrillamail.com',
                '10minutemail.com',
                'tempmail.com',
                'temp-mail.org',
                'throwawaymail.com',
                'yopmail.com',
                'getnada.com',
                'trashmail.com',
                'sharklasers.com',
                'maildrop.cc',
                'dispostable.com',
            ],
            array_map('trim', explode(',', (string) env('DISPOSABLE_EMAIL_DOMAINS', ''))),
        )))),
    ],

];

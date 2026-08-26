<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Credit cost per endpoint
    |--------------------------------------------------------------------------
    |
    | How many credits a single successful API call to each endpoint consumes.
    | Mirrors context.dev: web/scrape endpoints are cheap, brand-data endpoints
    | are 10x because they fan out to multiple fetches + extraction.
    |
    */

    'credit_costs' => [
        // Web family
        'scrape' => 1,
        'html' => 1,
        'images' => 1,
        'links' => 1,
        'metadata' => 1,
        'sitemap' => 1,
        'jsonld' => 1,
        'extract' => 15,
        'screenshot' => 1,
        'crawl' => 5,
        'query' => 5,

        // Company / brand family
        'logo' => 10,
        'brand' => 10,
        'transaction' => 10,
        'company' => [
            'colors' => 10,
            'description' => 10,
            'socials' => 10,
            'fonts' => 10,
            'styleguide' => 10,
            'address' => 10,
        ],
        'classify' => [
            'naics' => 10,
            'sic' => 10,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Stripe Billing Meter
    |--------------------------------------------------------------------------
    |
    | The meter event name reported to Stripe Billing Meters for overage credits
    | consumed beyond a plan's included allowance. Only used when Stripe is live;
    | in keyless/demo mode overage is tracked locally and never reported.
    |
    */

    'meter_event' => env('STRIPE_METER_EVENT', 'trawl_credits'),

    /*
    |--------------------------------------------------------------------------
    | Plans
    |--------------------------------------------------------------------------
    |
    | The "credits" allowance resets every billing period. "rate_limit" is the
    | per-minute request ceiling enforced by the throttle middleware. The
    | Stripe "price" id is read from the environment so the app runs keyless in
    | demo mode and only talks to Stripe once real credentials are present.
    |
    */

    'plans' => [

        'free' => [
            'name' => 'Free',
            'price' => 0,
            'price_label' => '$0',
            'credits' => 500,
            'logo_link_requests' => 10_000,
            'rate_limit' => 10,
            'overage_per_10k' => null,
            'overage_ceiling' => 0,
            'support' => 'Community',
            'stripe_price' => null,
            'features' => [
                '500 API credits / month',
                '10,000 Logo Link requests',
                '10 requests / minute',
                'Scrape, Brand & Logo APIs',
                'Community support',
            ],
        ],

        'pro' => [
            'name' => 'Pro',
            'price' => 149,
            'price_label' => '$149',
            'credits' => 200_000,
            'logo_link_requests' => 2_500_000,
            'rate_limit' => 300,
            'overage_per_10k' => 9,
            'overage_ceiling' => 2_000_000,
            'support' => 'Email & Slack',
            'stripe_price' => env('STRIPE_PRICE_PRO'),
            'stripe_overage_price' => env('STRIPE_OVERAGE_PRICE_PRO'),
            'features' => [
                '200,000 API credits / month',
                '2.5M Logo Link requests',
                '300 requests / minute',
                '$9 per 10K credit overage',
                'Email & Slack support',
            ],
        ],

        'scale' => [
            'name' => 'Scale',
            'price' => 949,
            'price_label' => '$949',
            'credits' => 2_500_000,
            'logo_link_requests' => 25_000_000,
            'rate_limit' => 1_200,
            'overage_per_10k' => 6,
            'overage_ceiling' => 25_000_000,
            'support' => 'Email, Slack & text',
            'stripe_price' => env('STRIPE_PRICE_SCALE'),
            'stripe_overage_price' => env('STRIPE_OVERAGE_PRICE_SCALE'),
            'features' => [
                '2,500,000 API credits / month',
                '25M Logo Link requests',
                '1,200 requests / minute',
                '$6 per 10K credit overage',
                'Email, Slack & text support',
            ],
        ],

    ],

];

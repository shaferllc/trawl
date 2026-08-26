<?php

use App\Models\UsageEvent;
use Illuminate\Support\Facades\Http;

const PAGE_HTML = <<<'HTML'
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Sample Page</title>
    <meta name="description" content="A sample page.">
    <meta name="robots" content="index,follow">
    <meta property="og:title" content="Sample OG">
    <meta property="og:image" content="https://site.test/og.png">
    <meta name="twitter:card" content="summary">
    <link rel="canonical" href="https://site.test/canonical">
    <link rel="icon" href="/favicon.ico">
    <script type="application/ld+json">{"@context":"https://schema.org","@type":"Organization","name":"Sample","address":{"@type":"PostalAddress","streetAddress":"123 Main St","addressLocality":"Springfield","addressRegion":"IL","postalCode":"62704"}}</script>
</head>
<body>
    <h1>Welcome</h1>
    <h2>Section</h2>
    <p>Body content here.</p>
    <img src="/logo.png" alt="Logo">
    <img src="https://cdn.site.test/banner.jpg" alt="Banner">
    <a href="/about">About</a>
    <a href="https://external.test/x">External</a>
</body>
</html>
HTML;

it('scrapes html via the html endpoint and debits one credit', function () {
    Http::fake(['site.test' => Http::response(PAGE_HTML)]);

    [$user, $token] = userWithApiKey();

    $response = $this->withToken($token)
        ->postJson('/v1/html', ['url' => 'https://site.test'])
        ->assertOk()
        ->assertJsonPath('data.format', 'html')
        ->assertJsonPath('credits.cost', 1);

    expect($response->json('data.content'))->toContain('Welcome');

    expect(UsageEvent::where('endpoint', 'html')->where('user_id', $user->id)->count())->toBe(1);
});

it('extracts images with og:image and a count', function () {
    Http::fake(['site.test' => Http::response(PAGE_HTML)]);

    [, $token] = userWithApiKey();

    $response = $this->withToken($token)
        ->postJson('/v1/images', ['url' => 'https://site.test'])
        ->assertOk()
        ->assertJsonPath('credits.cost', 1);

    $srcs = collect($response->json('data.images'))->pluck('src');
    expect($srcs)->toContain('https://site.test/logo.png')
        ->and($srcs)->toContain('https://cdn.site.test/banner.jpg')
        ->and($srcs)->toContain('https://site.test/og.png')
        ->and($response->json('data.count'))->toBe(3);

    expect(UsageEvent::where('endpoint', 'images')->count())->toBe(1);
});

it('splits links into internal and external', function () {
    Http::fake(['site.test' => Http::response(PAGE_HTML)]);

    [, $token] = userWithApiKey();

    $response = $this->withToken($token)
        ->postJson('/v1/links', ['url' => 'https://site.test'])
        ->assertOk()
        ->assertJsonPath('credits.cost', 1)
        ->assertJsonPath('data.counts.internal', 1)
        ->assertJsonPath('data.counts.external', 1);

    expect(collect($response->json('data.internal'))->pluck('href'))->toContain('https://site.test/about')
        ->and(collect($response->json('data.external'))->pluck('href'))->toContain('https://external.test/x');

    expect(UsageEvent::where('endpoint', 'links')->count())->toBe(1);
});

it('returns full metadata with og, twitter and headings', function () {
    Http::fake(['site.test' => Http::response(PAGE_HTML)]);

    [, $token] = userWithApiKey();

    $response = $this->withToken($token)
        ->postJson('/v1/metadata', ['url' => 'https://site.test'])
        ->assertOk()
        ->assertJsonPath('data.title', 'Sample Page')
        ->assertJsonPath('data.lang', 'en')
        ->assertJsonPath('data.robots', 'index,follow')
        ->assertJsonPath('data.canonical', 'https://site.test/canonical')
        ->assertJsonPath('data.open_graph.title', 'Sample OG')
        ->assertJsonPath('data.twitter.card', 'summary')
        ->assertJsonPath('credits.cost', 1);

    expect(collect($response->json('data.headings'))->pluck('text'))->toContain('Welcome');

    expect(UsageEvent::where('endpoint', 'metadata')->count())->toBe(1);
});

it('extracts json-ld structured data and distinct types', function () {
    Http::fake(['site.test' => Http::response(PAGE_HTML)]);

    [, $token] = userWithApiKey();

    $response = $this->withToken($token)
        ->postJson('/v1/jsonld', ['url' => 'https://site.test'])
        ->assertOk()
        ->assertJsonPath('credits.cost', 1);

    expect($response->json('data.types'))->toContain('Organization')
        ->and($response->json('data.jsonld.0.name'))->toBe('Sample');

    expect(UsageEvent::where('endpoint', 'jsonld')->count())->toBe(1);
});

it('discovers and parses a sitemap', function () {
    Http::fake([
        'site.test/robots.txt' => Http::response("User-agent: *\nSitemap: https://site.test/sitemap.xml"),
        'site.test/sitemap.xml' => Http::response(
            '<?xml version="1.0"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>https://site.test/</loc></url><url><loc>https://site.test/about</loc></url></urlset>'
        ),
    ]);

    [, $token] = userWithApiKey();

    $response = $this->withToken($token)
        ->getJson('/v1/sitemap?domain=site.test')
        ->assertOk()
        ->assertJsonPath('data.total', 2)
        ->assertJsonPath('data.truncated', false)
        ->assertJsonPath('credits.cost', 1);

    expect($response->json('data.urls'))->toContain('https://site.test/about');

    expect(UsageEvent::where('endpoint', 'sitemap')->count())->toBe(1);
});

it('crawls a site same-host as a queued job and returns markdown pages', function () {
    Http::fake([
        'site.test' => Http::response('<html><head><title>Home</title></head><body><h1>Home</h1><a href="/about">About</a><a href="https://external.test">Ext</a></body></html>'),
        'site.test/about' => Http::response('<html><head><title>About</title></head><body><h1>About us</h1></body></html>'),
        '*' => Http::response('<html><body>other</body></html>'),
    ]);

    [, $token] = userWithApiKey('pro');

    // The crawl is accepted and queued; with the sync queue it runs inline.
    $jobId = $this->withToken($token)
        ->postJson('/v1/crawl', ['url' => 'https://site.test', 'max_pages' => 5])
        ->assertStatus(202)
        ->assertJsonPath('data.status', 'queued')
        ->json('data.job_id');

    expect($jobId)->not->toBeNull();

    $response = $this->withToken($token)
        ->getJson("/v1/jobs/{$jobId}")
        ->assertOk()
        ->assertJsonPath('data.status', 'succeeded')
        ->assertJsonPath('credits.cost', 0);

    $titles = collect($response->json('data.result.pages'))->pluck('title');
    expect($titles)->toContain('Home')
        ->and($response->json('data.result.count'))->toBeGreaterThanOrEqual(1);

    expect(UsageEvent::where('endpoint', 'crawl')->count())->toBe(1);
});

it('returns an mshots screenshot url', function () {
    [, $token] = userWithApiKey();

    $response = $this->withToken($token)
        ->getJson('/v1/screenshot?url='.urlencode('https://site.test/page'))
        ->assertOk()
        ->assertJsonPath('data.provider', 'mshots')
        ->assertJsonPath('credits.cost', 1);

    expect($response->json('data.screenshot_url'))->toContain('s.wordpress.com/mshots/v1/');

    expect(UsageEvent::where('endpoint', 'screenshot')->count())->toBe(1);
});

it('rejects an images request without an api key', function () {
    $this->postJson('/v1/images', ['url' => 'https://site.test'])
        ->assertStatus(401)
        ->assertJsonPath('error.code', 'unauthorized');
});

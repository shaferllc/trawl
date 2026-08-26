<?php

use App\Services\ScrapeService;
use Illuminate\Support\Facades\Http;

it('converts fetched html to markdown and strips noise', function () {
    Http::fake([
        'site.test' => Http::response(<<<'HTML'
        <html><head><title>Docs</title><meta name="description" content="Read me"></head>
        <body>
            <nav>menu</nav>
            <script>console.log('x')</script>
            <h1>Heading</h1>
            <p>Some <strong>bold</strong> content.</p>
            <footer>footer</footer>
        </body></html>
        HTML),
    ]);

    $result = app(ScrapeService::class)->scrape('https://site.test');

    expect($result['title'])->toBe('Docs')
        ->and($result['description'])->toBe('Read me')
        ->and($result['format'])->toBe('markdown')
        ->and($result['content'])->toContain('Heading')
        ->and($result['content'])->toContain('**bold**')
        ->and($result['content'])->not->toContain('console.log')
        ->and($result['content'])->not->toContain('menu');
});

it('throws when the upstream returns an error status', function () {
    Http::fake(['*' => Http::response('boom', 500)]);

    app(ScrapeService::class)->scrape('https://site.test');
})->throws(RuntimeException::class);

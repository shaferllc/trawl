<?php

use App\Services\SitemapService;
use Illuminate\Support\Facades\Http;

it('follows a sitemap index into child sitemaps', function () {
    Http::fake([
        'site.test/robots.txt' => Http::response('Sitemap: https://site.test/sitemap_index.xml'),
        'site.test/sitemap_index.xml' => Http::response(
            '<?xml version="1.0"?><sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.
            '<sitemap><loc>https://site.test/sm1.xml</loc></sitemap>'.
            '<sitemap><loc>https://site.test/sm2.xml</loc></sitemap>'.
            '</sitemapindex>'
        ),
        'site.test/sm1.xml' => Http::response(
            '<?xml version="1.0"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>https://site.test/a</loc></url></urlset>'
        ),
        'site.test/sm2.xml' => Http::response(
            '<?xml version="1.0"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>https://site.test/b</loc></url></urlset>'
        ),
        'site.test/sitemap.xml' => Http::response('', 404),
    ]);

    $result = app(SitemapService::class)->sitemap('site.test');

    expect($result['urls'])->toContain('https://site.test/a')
        ->and($result['urls'])->toContain('https://site.test/b')
        ->and($result['total'])->toBe(2);
});

it('falls back to /sitemap.xml when robots has no sitemap line', function () {
    Http::fake([
        'site.test/robots.txt' => Http::response('User-agent: *'),
        'site.test/sitemap.xml' => Http::response(
            '<?xml version="1.0"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>https://site.test/home</loc></url></urlset>'
        ),
    ]);

    $result = app(SitemapService::class)->sitemap('https://www.site.test/');

    expect($result['domain'])->toBe('site.test')
        ->and($result['urls'])->toContain('https://site.test/home');
});

<?php

use App\Http\Controllers\Api\V1\AddressController;
use App\Http\Controllers\Api\V1\BrandController;
use App\Http\Controllers\Api\V1\ClassificationController;
use App\Http\Controllers\Api\V1\CompanyController;
use App\Http\Controllers\Api\V1\CrawlController;
use App\Http\Controllers\Api\V1\ExtractController;
use App\Http\Controllers\Api\V1\HtmlController;
use App\Http\Controllers\Api\V1\ImageController;
use App\Http\Controllers\Api\V1\JobController;
use App\Http\Controllers\Api\V1\JsonLdController;
use App\Http\Controllers\Api\V1\LinkController;
use App\Http\Controllers\Api\V1\LogoController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\MetadataController;
use App\Http\Controllers\Api\V1\QueryController;
use App\Http\Controllers\Api\V1\ScrapeController;
use App\Http\Controllers\Api\V1\ScreenshotController;
use App\Http\Controllers\Api\V1\SitemapController;
use App\Http\Controllers\Api\V1\TransactionController;
use App\Http\Controllers\LogoLinkController;
use App\Http\Controllers\OpenApiController;
use App\Http\Middleware\ApplyDeprecationHeaders;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->middleware(['apikey', 'throttle:api', ApplyDeprecationHeaders::class])
    ->group(function () {
        Route::get('me', MeController::class)->name('api.v1.me');
        Route::get('jobs/{id}', JobController::class)->name('api.v1.jobs.show');

        // Web family
        Route::post('scrape', ScrapeController::class)->name('api.v1.scrape');
        Route::post('html', HtmlController::class)->name('api.v1.html');
        Route::post('images', ImageController::class)->name('api.v1.images');
        Route::post('links', LinkController::class)->name('api.v1.links');
        Route::post('metadata', MetadataController::class)->name('api.v1.metadata');
        Route::get('sitemap', SitemapController::class)->name('api.v1.sitemap');
        Route::post('crawl', CrawlController::class)->name('api.v1.crawl');
        Route::post('jsonld', JsonLdController::class)->name('api.v1.jsonld');
        Route::post('extract', ExtractController::class)->name('api.v1.extract');
        Route::get('screenshot', ScreenshotController::class)->name('api.v1.screenshot');
        Route::post('query', QueryController::class)->name('api.v1.query');

        // Company / brand family
        Route::post('brand', BrandController::class)->name('api.v1.brand');
        Route::get('logo', LogoController::class)->name('api.v1.logo');
        Route::post('company/colors', [CompanyController::class, 'colors'])->name('api.v1.company.colors');
        Route::post('company/description', [CompanyController::class, 'description'])->name('api.v1.company.description');
        Route::post('company/socials', [CompanyController::class, 'socials'])->name('api.v1.company.socials');
        Route::post('company/fonts', [CompanyController::class, 'fonts'])->name('api.v1.company.fonts');
        Route::post('company/styleguide', [CompanyController::class, 'styleguide'])->name('api.v1.company.styleguide');
        Route::post('company/address', AddressController::class)->name('api.v1.company.address');
        Route::post('classify/naics', [ClassificationController::class, 'naics'])->name('api.v1.classify.naics');
        Route::post('classify/sic', [ClassificationController::class, 'sic'])->name('api.v1.classify.sic');
        Route::post('transaction', TransactionController::class)->name('api.v1.transaction');
    });

// Logo Link — public, token-metered image endpoint (embeddable in <img>).
Route::get('logo/{domain}', LogoLinkController::class)
    ->middleware('throttle:600,1')
    ->name('logo-link');

// OpenAPI 3.1 document — source of truth for the docs and SDKs.
Route::get('openapi.json', OpenApiController::class)->name('openapi');

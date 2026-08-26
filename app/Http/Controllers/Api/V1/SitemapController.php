<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\MeterCredits;
use App\Services\SitemapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SitemapController extends ApiController
{
    public function __construct(MeterCredits $meter, private readonly SitemapService $sitemaps)
    {
        parent::__construct($meter);
    }

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'domain' => ['required', 'string', 'max:255'],
        ]);

        return $this->metered($request, 'sitemap', $validated['domain'], fn () => $this->sitemaps->sitemap($validated['domain']));
    }
}

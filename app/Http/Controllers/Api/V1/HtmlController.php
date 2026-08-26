<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\MeterCredits;
use App\Services\ScrapeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HtmlController extends ApiController
{
    public function __construct(MeterCredits $meter, private readonly ScrapeService $scraper)
    {
        parent::__construct($meter);
    }

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'url', 'max:2048'],
            'render' => ['sometimes', 'boolean'],
        ]);

        $render = (bool) ($validated['render'] ?? false);

        return $this->metered($request, 'html', $validated['url'], fn () => $this->scraper->scrape($validated['url'], 'html', $render));
    }
}

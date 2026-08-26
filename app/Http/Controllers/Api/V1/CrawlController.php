<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CrawlController extends ApiController
{
    /**
     * Crawls can visit many pages and exceed a request's time budget, so they run
     * as a queued job. Returns 202 with a job id to poll via GET /v1/jobs/{id}.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'url', 'max:2048'],
            'max_pages' => ['sometimes', 'integer', 'min:1', 'max:25'],
            'callback_url' => ['sometimes', 'url', 'max:2048'],
        ]);

        return $this->meteredAsync($request, 'crawl', $validated['url'], $validated);
    }
}

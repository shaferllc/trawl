<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\MeterCredits;
use App\Services\StructuredDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET the raw JSON-LD / microdata structured data from a page. This is the
 * endpoint formerly served at /v1/extract; /v1/extract now does schema-driven
 * structured extraction (see ExtractController).
 */
class JsonLdController extends ApiController
{
    public function __construct(MeterCredits $meter, private readonly StructuredDataService $structured)
    {
        parent::__construct($meter);
    }

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'url', 'max:2048'],
        ]);

        return $this->metered($request, 'jsonld', $validated['url'], fn () => $this->structured->extract($validated['url']));
    }
}

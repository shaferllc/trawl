<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\MeterCredits;
use App\Services\ExtractService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Schema-driven structured extraction: a page URL plus a field-map schema
 * ({ "title": "string", "price": "number" }) returns a JSON object with one key
 * per requested field. Raw JSON-LD/microdata now lives at /v1/jsonld.
 */
class ExtractController extends ApiController
{
    public function __construct(MeterCredits $meter, private readonly ExtractService $extract)
    {
        parent::__construct($meter);
    }

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'url', 'max:2048'],
            'schema' => ['required', 'array', 'min:1', 'max:50'],
            'schema.*' => ['required', 'string', 'in:string,number,integer,int,float,boolean,bool'],
        ]);

        return $this->metered(
            $request,
            'extract',
            $validated['url'],
            fn () => $this->extract->extract($validated['url'], $validated['schema']),
        );
    }
}

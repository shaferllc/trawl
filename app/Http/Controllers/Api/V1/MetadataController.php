<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\MeterCredits;
use App\Services\MetadataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MetadataController extends ApiController
{
    public function __construct(MeterCredits $meter, private readonly MetadataService $metadata)
    {
        parent::__construct($meter);
    }

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'url', 'max:2048'],
        ]);

        return $this->metered($request, 'metadata', $validated['url'], fn () => $this->metadata->metadata($validated['url']));
    }
}

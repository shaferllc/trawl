<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\MeterCredits;
use App\Services\ImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ImageController extends ApiController
{
    public function __construct(MeterCredits $meter, private readonly ImageService $images)
    {
        parent::__construct($meter);
    }

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'url', 'max:2048'],
        ]);

        return $this->metered($request, 'images', $validated['url'], fn () => $this->images->images($validated['url']));
    }
}

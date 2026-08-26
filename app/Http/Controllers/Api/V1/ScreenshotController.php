<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\MeterCredits;
use App\Services\ScreenshotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScreenshotController extends ApiController
{
    public function __construct(MeterCredits $meter, private readonly ScreenshotService $screenshots)
    {
        parent::__construct($meter);
    }

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'url', 'max:2048'],
            'width' => ['sometimes', 'integer', 'min:200', 'max:3840'],
            'height' => ['sometimes', 'integer', 'min:200', 'max:2160'],
            'full_page' => ['sometimes', 'boolean'],
        ]);

        $width = (int) ($validated['width'] ?? 1280);
        $height = (int) ($validated['height'] ?? 960);
        $fullPage = (bool) ($validated['full_page'] ?? false);

        return $this->metered($request, 'screenshot', $validated['url'], fn () => $this->screenshots->screenshot($validated['url'], $width, $height, $fullPage));
    }
}

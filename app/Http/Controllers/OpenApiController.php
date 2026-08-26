<?php

namespace App\Http\Controllers;

use App\Support\OpenApiGenerator;
use Illuminate\Http\JsonResponse;

/**
 * Serves the OpenAPI 3.1 document — the source of truth for the docs and SDKs.
 */
class OpenApiController
{
    public function __invoke(OpenApiGenerator $generator): JsonResponse
    {
        return response()->json($generator->generate())
            ->header('Cache-Control', 'public, max-age=3600');
    }
}

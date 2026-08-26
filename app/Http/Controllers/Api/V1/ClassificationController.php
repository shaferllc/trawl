<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\MeterCredits;
use App\Services\ClassificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClassificationController extends ApiController
{
    public function __construct(MeterCredits $meter, private readonly ClassificationService $classifier)
    {
        parent::__construct($meter);
    }

    public function naics(Request $request): JsonResponse
    {
        $input = $this->resolveInput($request);

        return $this->metered($request, 'classify.naics', $input, fn () => $this->classifier->classify($input, 'naics'));
    }

    public function sic(Request $request): JsonResponse
    {
        $input = $this->resolveInput($request);

        return $this->metered($request, 'classify.sic', $input, fn () => $this->classifier->classify($input, 'sic'));
    }

    private function resolveInput(Request $request): string
    {
        $validated = $request->validate([
            'domain' => ['required_without:company', 'nullable', 'string', 'max:255'],
            'company' => ['required_without:domain', 'nullable', 'string', 'max:255'],
        ]);

        return $validated['domain'] ?? $validated['company'];
    }
}

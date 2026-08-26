<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\MeterCredits;
use App\Services\LogoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LogoController extends ApiController
{
    public function __construct(MeterCredits $meter, private readonly LogoService $logos)
    {
        parent::__construct($meter);
    }

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'domain' => ['required', 'string', 'max:255'],
        ]);

        return $this->metered($request, 'logo', $validated['domain'], fn () => $this->logos->resolve($validated['domain']));
    }
}

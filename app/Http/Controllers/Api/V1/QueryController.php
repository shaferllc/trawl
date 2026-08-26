<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\MeterCredits;
use App\Services\QueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QueryController extends ApiController
{
    public function __construct(MeterCredits $meter, private readonly QueryService $queries)
    {
        parent::__construct($meter);
    }

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'url', 'max:2048'],
            'question' => ['required', 'string', 'max:500'],
        ]);

        return $this->metered($request, 'query', $validated['url'], fn () => $this->queries->answer($validated['url'], $validated['question']));
    }
}

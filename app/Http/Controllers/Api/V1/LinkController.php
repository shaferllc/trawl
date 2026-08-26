<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\MeterCredits;
use App\Services\LinkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LinkController extends ApiController
{
    public function __construct(MeterCredits $meter, private readonly LinkService $links)
    {
        parent::__construct($meter);
    }

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'url', 'max:2048'],
        ]);

        return $this->metered($request, 'links', $validated['url'], fn () => $this->links->links($validated['url']));
    }
}

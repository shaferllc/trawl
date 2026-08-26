<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\MeterCredits;
use App\Services\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends ApiController
{
    public function __construct(MeterCredits $meter, private readonly TransactionService $transactions)
    {
        parent::__construct($meter);
    }

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'descriptor' => ['required', 'string', 'max:255'],
        ]);

        return $this->metered($request, 'transaction', $validated['descriptor'], fn () => $this->transactions->identify($validated['descriptor']));
    }
}

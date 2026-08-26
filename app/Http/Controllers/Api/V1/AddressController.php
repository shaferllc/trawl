<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\MeterCredits;
use App\Services\AddressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AddressController extends ApiController
{
    public function __construct(MeterCredits $meter, private readonly AddressService $addresses)
    {
        parent::__construct($meter);
    }

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'domain' => ['required_without_all:email,company', 'nullable', 'string', 'max:255'],
            'email' => ['required_without_all:domain,company', 'nullable', 'email'],
            'company' => ['required_without_all:domain,email', 'nullable', 'string', 'max:255'],
        ]);

        $input = $validated['domain'] ?? $validated['email'] ?? $validated['company'];

        return $this->metered($request, 'company.address', $input, fn () => $this->addresses->address($input));
    }
}

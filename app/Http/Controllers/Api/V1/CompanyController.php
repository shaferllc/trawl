<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\MeterCredits;
use App\Services\BrandService;
use App\Services\StyleguideService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanyController extends ApiController
{
    public function __construct(
        MeterCredits $meter,
        private readonly BrandService $brands,
        private readonly StyleguideService $styleguide,
    ) {
        parent::__construct($meter);
    }

    public function colors(Request $request): JsonResponse
    {
        $input = $this->companyInput($request);

        return $this->metered($request, 'company.colors', $input, function () use ($input) {
            $profile = $this->brands->profile($input);

            return [
                'domain' => $profile['domain'],
                'colors' => $profile['colors'],
                'theme_color' => $profile['theme_color'],
            ];
        });
    }

    public function description(Request $request): JsonResponse
    {
        $input = $this->companyInput($request);

        return $this->metered($request, 'company.description', $input, function () use ($input) {
            $profile = $this->brands->profile($input);

            return [
                'domain' => $profile['domain'],
                'name' => $profile['name'],
                'description' => $profile['description'],
            ];
        });
    }

    public function socials(Request $request): JsonResponse
    {
        $input = $this->companyInput($request);

        return $this->metered($request, 'company.socials', $input, function () use ($input) {
            $profile = $this->brands->profile($input);

            return [
                'domain' => $profile['domain'],
                'socials' => $profile['socials'],
            ];
        });
    }

    public function fonts(Request $request): JsonResponse
    {
        $input = $this->companyInput($request);

        return $this->metered($request, 'company.fonts', $input, function () use ($input) {
            $profile = $this->brands->profile($input);

            return [
                'domain' => $profile['domain'],
                'fonts' => $profile['fonts'],
            ];
        });
    }

    public function styleguide(Request $request): JsonResponse
    {
        $input = $this->companyInput($request);

        return $this->metered($request, 'company.styleguide', $input, fn () => $this->styleguide->styleguide($input));
    }

    /**
     * Resolve the company identifier from domain (preferred), company or email.
     */
    private function companyInput(Request $request): string
    {
        $validated = $request->validate([
            'domain' => ['required_without_all:email,company', 'nullable', 'string', 'max:255'],
            'email' => ['required_without_all:domain,company', 'nullable', 'email'],
            'company' => ['required_without_all:domain,email', 'nullable', 'string', 'max:255'],
        ]);

        return $validated['domain'] ?? $validated['email'] ?? $validated['company'];
    }
}

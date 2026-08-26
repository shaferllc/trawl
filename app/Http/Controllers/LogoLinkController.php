<?php

namespace App\Http\Controllers;

use App\Actions\MeterCredits;
use App\Exceptions\EgressException;
use App\Models\Organization;
use App\Services\LogoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Logo Link — a public, image-style endpoint that redirects to the best logo
 * for a domain. Embed it directly in an <img> tag with a publishable token:
 *
 *   <img src="https://trawl.dev/logo/stripe.com?token=pk_live_…">
 *
 * Metered against the org's separate logo_link_requests allowance, not API
 * credits.
 */
class LogoLinkController
{
    public function __construct(
        private readonly LogoService $logos,
        private readonly MeterCredits $meter,
    ) {}

    public function __invoke(Request $request, string $domain): JsonResponse|RedirectResponse
    {
        $token = trim((string) $request->query('token', ''));
        $organization = $token === '' ? null : Organization::query()->where('logo_link_token', $token)->first();

        if (! $organization instanceof Organization) {
            return $this->error('invalid_token', 'Pass a valid Logo Link token as ?token=pk_live_…', 401);
        }

        if ($organization->logoLinkRemaining() <= 0) {
            return $this->error('logo_link_quota_exceeded', 'This organization has used all Logo Link requests for the period.', 402);
        }

        try {
            $result = $this->logos->resolve($domain);
        } catch (EgressException $e) {
            return $this->error('invalid_domain', $e->getMessage(), 422);
        } catch (Throwable $e) {
            report($e);

            return $this->error('internal_error', 'Could not resolve a logo for that domain.', 500);
        }

        $this->meter->record(
            organization: $organization,
            actor: null,
            apiKey: null,
            endpoint: 'logo_link',
            credits: 0,
            target: $result['domain'],
        );

        return redirect()->away($result['logo_url'], 302)
            ->header('Cache-Control', 'public, max-age=86400');
    }

    private function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json(['error' => ['code' => $code, 'message' => $message]], $status);
    }
}

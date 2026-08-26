<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiKey
{
    /**
     * Authenticate the request with a Trawl API key supplied as a bearer token,
     * binding the owning user as the request user for downstream handlers.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return $this->unauthorized('Missing API key. Pass it as "Authorization: Bearer tk_live_…".');
        }

        $key = ApiKey::resolve($token);

        if (! $key) {
            return $this->unauthorized('Invalid or revoked API key.');
        }

        if ($key->organization?->isSuspended()) {
            return response()->json([
                'error' => [
                    'code' => 'organization_suspended',
                    'message' => 'This organization is suspended. Contact abuse@trawl.dev.',
                ],
            ], 403);
        }

        $key->forceFill(['last_used_at' => now()])->saveQuietly();

        $request->attributes->set('api_key', $key);
        $request->attributes->set('organization', $key->organization);
        $request->setUserResolver(fn () => $key->user);

        return $next($request);
    }

    private function unauthorized(string $message): Response
    {
        return response()->json([
            'error' => [
                'code' => 'unauthorized',
                'message' => $message,
            ],
        ], 401);
    }
}

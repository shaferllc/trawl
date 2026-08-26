<?php

use App\Http\Middleware\EnsureApiKey;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: '',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            RateLimiter::for('api', function (Request $request) {
                $perMinute = $request->attributes->get('organization')?->rateLimit() ?? 10;
                $key = $request->attributes->get('api_key')?->id ?? $request->ip();

                return Limit::perMinute($perMinute)->by("api:{$key}")->response(
                    fn () => response()->json([
                        'error' => [
                            'code' => 'rate_limited',
                            'message' => 'Rate limit exceeded for your plan. Slow down or upgrade for a higher limit.',
                        ],
                    ], 429)
                );
            });
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'apikey' => EnsureApiKey::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'stripe/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('v1/*') || $request->is('api/*'),
        );
    })->create();

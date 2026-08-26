<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Deep health check for uptime monitors and the silent-killer alerting.
 * Unlike the shallow `/up` probe, this verifies the data dependencies the API
 * actually needs (database + cache/queue backend) and returns 503 if any are
 * down so a monitor can page.
 */
class HealthController
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->check(fn () => DB::connection()->select('select 1')),
            'cache' => $this->check(function () {
                Cache::store()->put('health:ping', '1', 5);

                return Cache::store()->get('health:ping') === '1';
            }),
        ];

        $ok = ! in_array(false, array_values($checks), true);

        return response()->json([
            'status' => $ok ? 'ok' : 'degraded',
            'checks' => $checks,
        ], $ok ? 200 : 503);
    }

    private function check(callable $probe): bool
    {
        try {
            return $probe() !== false;
        } catch (Throwable) {
            return false;
        }
    }
}

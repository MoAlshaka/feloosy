<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * Scheduled work without a worker process.
 *
 * Wasmer Edge keeps no long-running process, so `schedule:work` cannot run
 * there. This endpoint runs the same command the scheduler would, and is called
 * either by the platform job in app.yaml or by any external scheduler. With no
 * CRON_TOKEN configured it answers 404, so it is closed unless opened on
 * purpose.
 */
class CronController extends Controller
{
    public function tick(Request $request): JsonResponse
    {
        $expected = (string) config('feloosy.cron_token');
        $given = (string) ($request->bearerToken() ?? $request->query('token', ''));

        if ($expected === '' || ! hash_equals($expected, $given)) {
            abort(404);
        }

        Artisan::call('feloosy:tick');

        return response()->json([
            'ok' => true,
            'ran_at' => now()->toIso8601String(),
            'output' => trim(Artisan::output()),
        ]);
    }
}

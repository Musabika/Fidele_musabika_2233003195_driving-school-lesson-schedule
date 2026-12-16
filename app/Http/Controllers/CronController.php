<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

/**
 * Runs the scheduled housekeeping over HTTP, for hosts that have no cron
 * daemon (Vercel). Called by Vercel Cron and by the GitHub Actions
 * "Scheduled tasks" workflow every 15 minutes.
 *
 * The commands are safe to run at any time (a lesson is reminded once,
 * a request is expired once), so they run on every call instead of relying
 * on the exact minute like `schedule:run` would.
 */
class CronController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $secret = (string) config('services.cron.secret');

        if ($secret === '' || ! hash_equals($secret, (string) $request->bearerToken())) {
            abort(403, 'Invalid cron secret.');
        }

        $lock = Cache::lock('cron-run', 300);

        if (! $lock->get()) {
            return response()->json(['message' => 'Already running.'], 409);
        }

        try {
            $results = [];

            foreach (['lessons:expire-requests', 'lessons:send-reminders'] as $command) {
                $results[$command] = $this->run($command);
            }

            // Pruning the audit trail only needs to happen once a day.
            if (Cache::add('cron-prune-'.today()->toDateString(), true, now()->addDay())) {
                $results['activity:prune'] = $this->run('activity:prune');
            }

            return response()->json(['message' => 'Scheduled tasks ran.', 'results' => $results]);
        } finally {
            $lock->release();
        }
    }

    private function run(string $command): array
    {
        $exitCode = Artisan::call($command);

        return ['ok' => $exitCode === 0, 'output' => trim(Artisan::output())];
    }
}

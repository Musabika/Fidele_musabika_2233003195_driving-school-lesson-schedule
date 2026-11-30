<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware('role:instructor') or ->middleware('role:student')
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        $allowed = collect($roles)->map(fn (string $r) => UserRole::from($r));

        if ($user && $allowed->contains($user->role)) {
            return $next($request);
        }

        $message = 'That page is reserved for '.$allowed->map->label()->join(' / ').' accounts.';

        // A logged-in user who lands on the other role's page (e.g. an old
        // bookmark) is taken to their own dashboard instead of an error page.
        if ($user && $request->isMethod('GET') && ! $request->expectsJson() && ! $request->is('api/*')) {
            return redirect()->route($user->role->dashboardRoute())->with('error', $message);
        }

        abort(403, $message);
    }
}

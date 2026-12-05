<?php

namespace App\Listeners;

use App\Support\Activity;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

/**
 * Records sign-ins, sign-outs and failed sign-in attempts in the audit trail.
 * Registered automatically by Laravel's event discovery (handle* methods).
 */
class LogAuthenticationActivity
{
    public function handleLogin(Login $event): void
    {
        Activity::log('auth.login', "{$event->user->name} signed in", $event->user, actor: $event->user);
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->user) {
            Activity::log('auth.logout', "{$event->user->name} signed out", $event->user, actor: $event->user);
        }
    }

    public function handleFailed(Failed $event): void
    {
        $email = (string) ($event->credentials['email'] ?? 'unknown');

        Activity::log('auth.failed', "Failed sign-in attempt for {$email}", $event->user, ['email' => $email], actor: null);
    }
}

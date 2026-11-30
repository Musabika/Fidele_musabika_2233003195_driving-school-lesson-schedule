<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Account management rules. Only administrators manage accounts, and an
 * administrator can never lock themselves out.
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isAdmin();
    }

    public function view(User $actor, User $user): bool
    {
        return $actor->isAdmin();
    }

    public function create(User $actor): bool
    {
        return $actor->isAdmin();
    }

    public function update(User $actor, User $user): bool
    {
        return $actor->isAdmin();
    }

    public function changeRole(User $actor, User $user): Response
    {
        if (! $actor->isAdmin()) {
            return Response::deny();
        }

        if ($actor->is($user)) {
            return Response::deny('You cannot change your own role.');
        }

        // Teaching/booking history would no longer make sense under another role.
        return $user->teachingLessons()->exists() || $user->bookedLessons()->exists()
            ? Response::deny('This user already has lessons, so their role can no longer be changed. Deactivate the account and create a new one instead.')
            : Response::allow();
    }

    public function toggleActive(User $actor, User $user): Response
    {
        if (! $actor->isAdmin()) {
            return Response::deny();
        }

        return $actor->is($user)
            ? Response::deny('You cannot deactivate your own account.')
            : Response::allow();
    }

    public function delete(User $actor, User $user): Response
    {
        if (! $actor->isAdmin()) {
            return Response::deny();
        }

        if ($actor->is($user)) {
            return Response::deny('You cannot delete your own account.');
        }

        return $user->teachingLessons()->exists() || $user->bookedLessons()->exists()
            ? Response::deny('This user has lesson history. Deactivate the account instead of deleting it.')
            : Response::allow();
    }
}

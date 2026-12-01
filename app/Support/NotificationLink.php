<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;

/** Works out where clicking a notification should take this user. */
class NotificationLink
{
    public static function for(User $user, DatabaseNotification $notification): string
    {
        $lessonId = $notification->data['lesson_id'] ?? null;

        if (! $lessonId) {
            return route('dashboard');
        }

        return match (true) {
            $user->isAdmin() => route('admin.lessons.show', $lessonId),
            $user->isInstructor() => route('instructor.lessons.show', $lessonId),
            default => route('student.lessons.show', $lessonId),
        };
    }
}

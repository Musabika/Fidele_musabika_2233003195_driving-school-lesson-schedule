<?php

namespace App\Notifications;

/** To the instructor: a student reviewed one of their lessons. */
class ReviewReceived extends LessonNotification
{
    public function title(): string
    {
        return 'New review from a student';
    }

    public function message(): string
    {
        $rating = $this->lesson->review?->rating;

        return "{$this->actor?->name} rated your {$this->what()} lesson on {$this->when()}".($rating ? " {$rating}/5." : '.');
    }

    public function icon(): string
    {
        return 'star';
    }

    public function tone(): string
    {
        return 'lemon';
    }
}

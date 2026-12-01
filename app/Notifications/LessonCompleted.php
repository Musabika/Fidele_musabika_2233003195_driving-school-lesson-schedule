<?php

namespace App\Notifications;

/** To the student: the instructor recorded feedback for a completed lesson. */
class LessonCompleted extends LessonNotification
{
    public function title(): string
    {
        return 'New feedback from your instructor';
    }

    public function message(): string
    {
        $rating = $this->lesson->rating ? " You were rated {$this->lesson->rating}/5." : '';

        return "{$this->actor?->name} added feedback for your {$this->what()} lesson on {$this->when()}.{$rating}";
    }

    public function icon(): string
    {
        return 'award';
    }

    public function tone(): string
    {
        return 'violet';
    }
}

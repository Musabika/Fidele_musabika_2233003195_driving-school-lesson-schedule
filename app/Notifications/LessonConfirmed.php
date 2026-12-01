<?php

namespace App\Notifications;

/** To the student: the instructor accepted the booking. */
class LessonConfirmed extends LessonNotification
{
    public function title(): string
    {
        return 'Lesson confirmed';
    }

    public function message(): string
    {
        return "{$this->actor?->name} confirmed your {$this->what()} lesson on {$this->when()} at {$this->lesson->location}.";
    }

    public function icon(): string
    {
        return 'check-circle';
    }

    public function tone(): string
    {
        return 'mint';
    }
}

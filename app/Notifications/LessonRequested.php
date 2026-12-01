<?php

namespace App\Notifications;

/** To the instructor: a student asked to book one of their slots. */
class LessonRequested extends LessonNotification
{
    public function title(): string
    {
        return 'New booking request';
    }

    public function message(): string
    {
        return "{$this->actor?->name} wants to book {$this->what()} on {$this->when()}.";
    }

    public function icon(): string
    {
        return 'inbox';
    }

    public function tone(): string
    {
        return 'peach';
    }
}

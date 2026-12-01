<?php

namespace App\Notifications;

/** To the student: their request was never confirmed before the lesson time. */
class LessonRequestExpired extends LessonNotification
{
    public function title(): string
    {
        return 'Booking request expired';
    }

    public function message(): string
    {
        return "Your request for {$this->what()} on {$this->when()} was not confirmed in time, so it has expired. Please book another slot.";
    }

    public function icon(): string
    {
        return 'hourglass';
    }

    public function tone(): string
    {
        return 'lemon';
    }
}

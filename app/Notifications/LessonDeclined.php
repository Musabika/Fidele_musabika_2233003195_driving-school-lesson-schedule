<?php

namespace App\Notifications;

/** To the student: the instructor declined the booking request. */
class LessonDeclined extends LessonNotification
{
    public function title(): string
    {
        return 'Booking request declined';
    }

    public function message(): string
    {
        return "{$this->actor?->name} could not accept your request for {$this->what()} on {$this->when()}. Please pick another slot.";
    }

    public function icon(): string
    {
        return 'x-circle';
    }

    public function tone(): string
    {
        return 'pink';
    }
}

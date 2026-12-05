<?php

namespace App\Notifications;

use App\Models\Lesson;
use App\Models\User;

/** To the instructor: a student moved their booking to another of your slots. */
class LessonRescheduled extends LessonNotification
{
    public function __construct(Lesson $lesson, ?User $actor, public string $previousTime)
    {
        parent::__construct($lesson, $actor);
    }

    public function title(): string
    {
        return 'Lesson rescheduled';
    }

    public function message(): string
    {
        return "{$this->actor?->name} moved their {$this->what()} lesson from {$this->previousTime} to {$this->when()}. Please confirm the new time.";
    }

    public function icon(): string
    {
        return 'repeat';
    }

    public function tone(): string
    {
        return 'sky';
    }
}

<?php

namespace App\Notifications;

/** To the other party (student, instructor or both): a lesson was cancelled. */
class LessonCancelled extends LessonNotification
{
    public function title(): string
    {
        return 'Lesson cancelled';
    }

    public function message(): string
    {
        $by = $this->actor?->isAdmin() ? 'The driving school office' : $this->actor?->name;
        $reason = $this->reason ? " Reason: {$this->reason}" : '';

        return "{$by} cancelled the {$this->what()} lesson on {$this->when()}.{$reason}";
    }

    public function icon(): string
    {
        return 'alert';
    }

    public function tone(): string
    {
        return 'pink';
    }
}

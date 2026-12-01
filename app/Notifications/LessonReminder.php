<?php

namespace App\Notifications;

use App\Models\User;

/** To the student and the instructor: a confirmed lesson starts soon. */
class LessonReminder extends LessonNotification
{
    private ?User $recipient = null;

    public function title(): string
    {
        return 'Upcoming lesson '.$this->lesson->starts_at->diffForHumans(['parts' => 1]);
    }

    public function message(): string
    {
        $other = $this->recipient?->is($this->lesson->instructor)
            ? $this->lesson->student?->name
            : $this->lesson->instructor->name;

        return "Reminder: {$this->what()} with {$other} on {$this->when()} at {$this->lesson->location}.";
    }

    public function icon(): string
    {
        return 'clock';
    }

    public function tone(): string
    {
        return 'sky';
    }

    public function toArray(object $notifiable): array
    {
        $this->recipient = $notifiable instanceof User ? $notifiable : null;

        return parent::toArray($notifiable);
    }
}

<?php

namespace App\Notifications;

use App\Models\Lesson;
use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * Base class for every lesson-related in-app notification.
 *
 * Stored in the `notifications` table (database channel) and shown under
 * the bell in the sidebar and on /notifications, and returned by the API.
 * The payload is a snapshot, so it still reads correctly if the lesson
 * changes again later.
 */
abstract class LessonNotification extends Notification
{
    public function __construct(
        public Lesson $lesson,
        public ?User $actor = null,
        public ?string $reason = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    abstract public function title(): string;

    abstract public function message(): string;

    /** Icon name from resources/views/components/icon.blade.php */
    abstract public function icon(): string;

    /** Clay tone: violet, mint, peach, pink, sky, lemon or slate. */
    abstract public function tone(): string;

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'lesson_id' => $this->lesson->id,
            'title' => $this->title(),
            'message' => $this->message(),
            'icon' => $this->icon(),
            'tone' => $this->tone(),
            'starts_at' => $this->lesson->starts_at->toIso8601String(),
            'actor' => $this->actor?->name,
        ];
    }

    protected function when(): string
    {
        return $this->lesson->starts_at->format('D d M').' at '.$this->lesson->starts_at->format('H:i');
    }

    protected function what(): string
    {
        return $this->lesson->type->label();
    }
}

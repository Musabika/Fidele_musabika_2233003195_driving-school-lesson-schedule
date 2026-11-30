<?php

namespace App\Enums;

enum LessonStatus: string
{
    case Available = 'available';   // published by instructor, nobody booked yet
    case Pending = 'pending';       // booked by a student, waiting for instructor approval
    case Confirmed = 'confirmed';   // approved by instructor
    case Completed = 'completed';   // lesson took place, feedback recorded
    case Cancelled = 'cancelled';   // cancelled by instructor (slot withdrawn)

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** CSS badge modifier used by the Blade views. */
    public function color(): string
    {
        return match ($this) {
            self::Available => 'blue',
            self::Pending => 'amber',
            self::Confirmed => 'green',
            self::Completed => 'gray',
            self::Cancelled => 'red',
        };
    }

    /** Statuses in which a lesson occupies a student's / instructor's calendar. */
    public static function active(): array
    {
        return [self::Pending, self::Confirmed];
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}

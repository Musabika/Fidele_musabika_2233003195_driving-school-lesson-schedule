<?php

namespace App\Console\Commands;

use App\Enums\LessonStatus;
use App\Models\Lesson;
use App\Notifications\LessonRequestExpired;
use App\Support\Activity;
use Illuminate\Console\Command;

/**
 * Booking requests that the instructor never answered can no longer happen
 * once the lesson time has passed. They are closed as "cancelled" with a
 * clear reason and the student is told. Runs every 15 minutes.
 */
class ExpireStaleRequests extends Command
{
    protected $signature = 'lessons:expire-requests';

    protected $description = 'Close booking requests that were not confirmed before the lesson started';

    public function handle(): int
    {
        $lessons = Lesson::query()
            ->with(['instructor', 'student'])
            ->status(LessonStatus::Pending)
            ->where('starts_at', '<=', now())
            ->get();

        foreach ($lessons as $lesson) {
            $lesson->forceFill([
                'status' => LessonStatus::Cancelled,
                'cancelled_at' => now(),
                'cancellation_reason' => 'Request expired: it was not confirmed before the lesson time.',
            ])->save();

            $lesson->student?->notify(new LessonRequestExpired($lesson, $lesson->instructor));
            Activity::log('lesson.expired', "{$lesson->student?->name}'s unanswered request for ".Activity::lessonLabel($lesson).' expired', $lesson, actor: null);
        }

        $this->components->info("Expired {$lessons->count()} unanswered ".str('request')->plural($lessons->count()).'.');

        return self::SUCCESS;
    }
}

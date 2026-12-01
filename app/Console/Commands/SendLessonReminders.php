<?php

namespace App\Console\Commands;

use App\Enums\LessonStatus;
use App\Models\Lesson;
use App\Notifications\LessonReminder;
use Illuminate\Console\Command;

/**
 * Reminds the student and the instructor about each confirmed lesson that
 * starts within the next N hours. Runs hourly from the scheduler
 * (routes/console.php); a lesson is only ever reminded once.
 */
class SendLessonReminders extends Command
{
    protected $signature = 'lessons:send-reminders {--hours=24 : Remind about lessons starting within this many hours}';

    protected $description = 'Send reminders for confirmed lessons that start soon';

    public function handle(): int
    {
        $hours = max(1, (int) $this->option('hours'));

        $lessons = Lesson::query()
            ->with(['instructor', 'student'])
            ->status(LessonStatus::Confirmed)
            ->whereNull('reminder_sent_at')
            ->whereBetween('starts_at', [now(), now()->addHours($hours)])
            ->get();

        foreach ($lessons as $lesson) {
            collect([$lesson->student, $lesson->instructor])
                ->filter(fn ($user) => $user?->is_active)
                ->each(fn ($user) => $user->notify(new LessonReminder($lesson)));

            $lesson->forceFill(['reminder_sent_at' => now()])->save();
        }

        $this->components->info("Sent reminders for {$lessons->count()} ".str('lesson')->plural($lessons->count()).'.');

        return self::SUCCESS;
    }
}

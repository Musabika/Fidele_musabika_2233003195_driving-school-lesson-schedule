<?php

namespace Tests\Feature;

use App\Enums\LessonStatus;
use App\Models\Lesson;
use App\Models\User;
use App\Notifications\LessonReminder;
use App\Notifications\LessonRequestExpired;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ScheduledTasksTest extends TestCase
{
    use RefreshDatabase;

    public function test_reminders_go_to_both_people_once_for_lessons_in_the_next_24_hours(): void
    {
        Notification::fake();
        $student = User::factory()->student()->create();
        $instructor = User::factory()->instructor()->create();

        $soon = Lesson::factory()->for($instructor, 'instructor')->at(now()->addHours(5))
            ->bookedBy($student, LessonStatus::Confirmed)->create();
        $later = Lesson::factory()->for($instructor, 'instructor')->at(now()->addDays(3))
            ->bookedBy($student, LessonStatus::Confirmed)->create();
        $pending = Lesson::factory()->for($instructor, 'instructor')->at(now()->addHours(8))
            ->bookedBy(User::factory()->student()->create())->create();

        $this->artisan('lessons:send-reminders')->assertSuccessful();

        Notification::assertSentToTimes($student, LessonReminder::class, 1);
        Notification::assertSentToTimes($instructor, LessonReminder::class, 1);
        $this->assertNotNull($soon->fresh()->reminder_sent_at);
        $this->assertNull($later->fresh()->reminder_sent_at);
        $this->assertNull($pending->fresh()->reminder_sent_at);

        // Running again does not send duplicates.
        $this->artisan('lessons:send-reminders')->assertSuccessful();
        Notification::assertSentToTimes($student, LessonReminder::class, 1);
    }

    public function test_reminder_names_the_other_person(): void
    {
        $student = User::factory()->student()->create(['name' => 'Student Sam']);
        $instructor = User::factory()->instructor()->create(['name' => 'Instructor Ines']);
        Lesson::factory()->for($instructor, 'instructor')->at(now()->addHours(2))
            ->bookedBy($student, LessonStatus::Confirmed)->create();

        $this->artisan('lessons:send-reminders');

        $this->assertStringContainsString('with Instructor Ines', $student->notifications()->sole()->data['message']);
        $this->assertStringContainsString('with Student Sam', $instructor->notifications()->sole()->data['message']);
    }

    public function test_unanswered_requests_expire_once_the_lesson_time_passes(): void
    {
        Notification::fake();
        $student = User::factory()->student()->create();

        $stale = Lesson::factory()->at(now()->subMinutes(10))->bookedBy($student)->create();
        $fresh = Lesson::factory()->at(now()->addDay())->bookedBy($student)->create();

        $this->artisan('lessons:expire-requests')->assertSuccessful();

        $this->assertSame(LessonStatus::Cancelled, $stale->fresh()->status);
        $this->assertStringContainsString('expired', $stale->fresh()->cancellation_reason);
        $this->assertSame(LessonStatus::Pending, $fresh->fresh()->status);
        Notification::assertSentToTimes($student, LessonRequestExpired::class, 1);
    }

    public function test_both_tasks_are_scheduled(): void
    {
        $commands = collect(app(Schedule::class)->events())->map->command->implode(' ');

        $this->assertStringContainsString('lessons:send-reminders', $commands);
        $this->assertStringContainsString('lessons:expire-requests', $commands);
    }
}

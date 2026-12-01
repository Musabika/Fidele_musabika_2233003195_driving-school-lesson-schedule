<?php

namespace Tests\Feature;

use App\Enums\LessonStatus;
use App\Models\Lesson;
use App\Models\User;
use App\Notifications\LessonCancelled;
use App\Notifications\LessonCompleted;
use App\Notifications\LessonConfirmed;
use App\Notifications\LessonDeclined;
use App\Notifications\LessonRequested;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $instructor;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->instructor = User::factory()->instructor()->create();
        $this->student = User::factory()->student()->create();
    }

    public function test_the_right_person_is_notified_at_every_step(): void
    {
        Notification::fake();
        $lesson = Lesson::factory()->for($this->instructor, 'instructor')->create();

        $this->actingAs($this->student)->post(route('student.book.store', $lesson));
        Notification::assertSentTo($this->instructor, LessonRequested::class);

        $this->actingAs($this->instructor)->patch(route('instructor.lessons.confirm', $lesson));
        Notification::assertSentTo($this->student, LessonConfirmed::class);

        $this->actingAs($this->instructor)->patch(route('instructor.lessons.cancel', $lesson), ['reason' => 'Car broke down']);
        Notification::assertSentTo($this->student, LessonCancelled::class,
            fn (LessonCancelled $n) => str_contains($n->message(), 'Car broke down'));
        Notification::assertNotSentTo($this->instructor, LessonCancelled::class);
    }

    public function test_student_is_told_when_a_request_is_declined(): void
    {
        Notification::fake();
        $lesson = Lesson::factory()->for($this->instructor, 'instructor')->bookedBy($this->student)->create();

        $this->actingAs($this->instructor)->patch(route('instructor.lessons.reject', $lesson));

        Notification::assertSentTo($this->student, LessonDeclined::class);
    }

    public function test_instructor_is_told_when_a_student_cancels(): void
    {
        Notification::fake();
        $lesson = Lesson::factory()->for($this->instructor, 'instructor')->at(now()->addDays(3))
            ->bookedBy($this->student, LessonStatus::Confirmed)->create();

        $this->actingAs($this->student)->patch(route('student.lessons.cancel', $lesson));

        Notification::assertSentTo($this->instructor, LessonCancelled::class);
        Notification::assertNotSentTo($this->student, LessonCancelled::class);
    }

    public function test_admin_cancellation_notifies_both_sides(): void
    {
        Notification::fake();
        $lesson = Lesson::factory()->for($this->instructor, 'instructor')->bookedBy($this->student, LessonStatus::Confirmed)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('admin.lessons.cancel', $lesson), ['reason' => 'Public holiday']);

        Notification::assertSentTo([$this->student, $this->instructor], LessonCancelled::class,
            fn (LessonCancelled $n) => str_starts_with($n->message(), 'The driving school office'));
    }

    public function test_student_is_told_when_feedback_is_added(): void
    {
        Notification::fake();
        $lesson = Lesson::factory()->for($this->instructor, 'instructor')->at(now()->subHour())
            ->bookedBy($this->student, LessonStatus::Confirmed)->create();

        $this->actingAs($this->instructor)->patch(route('instructor.lessons.complete', $lesson), ['feedback' => 'Great progress', 'rating' => 5]);

        Notification::assertSentTo($this->student, LessonCompleted::class);
    }

    public function test_notifications_page_opens_and_marks_items_as_read(): void
    {
        $lesson = Lesson::factory()->for($this->instructor, 'instructor')->create();
        $this->actingAs($this->student)->post(route('student.book.store', $lesson));

        $notification = $this->instructor->fresh()->unreadNotifications()->sole();

        $this->actingAs($this->instructor)->get(route('instructor.dashboard'))->assertSee('Notifications');
        $this->actingAs($this->instructor)->get(route('notifications.index'))
            ->assertOk()->assertSee('New booking request')->assertSee($this->student->name);

        $this->actingAs($this->instructor)->get(route('notifications.open', $notification->id))
            ->assertRedirect(route('instructor.lessons.show', $lesson));
        $this->assertNotNull($notification->fresh()->read_at);

        $this->actingAs($this->instructor)->delete(route('notifications.destroy-read'));
        $this->assertSame(0, $this->instructor->notifications()->count());
    }

    public function test_users_cannot_open_someone_elses_notification(): void
    {
        $lesson = Lesson::factory()->for($this->instructor, 'instructor')->create();
        $this->actingAs($this->student)->post(route('student.book.store', $lesson));
        $notification = $this->instructor->notifications()->sole();

        $this->actingAs($this->student)->get(route('notifications.open', $notification->id))->assertNotFound();
    }

    public function test_notifications_api(): void
    {
        $lesson = Lesson::factory()->for($this->instructor, 'instructor')->create();
        $this->actingAs($this->student)->post(route('student.book.store', $lesson));

        Sanctum::actingAs($this->instructor);
        $id = $this->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('meta.unread_count', 1)
            ->assertJsonPath('data.0.type', 'LessonRequested')
            ->assertJsonPath('data.0.lesson_id', $lesson->id)
            ->json('data.0.id');

        $this->postJson("/api/v1/notifications/{$id}/read")->assertOk();
        $this->getJson('/api/v1/notifications?unread=1')->assertOk()->assertJsonCount(0, 'data');
    }
}

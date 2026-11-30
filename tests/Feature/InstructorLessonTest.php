<?php

namespace Tests\Feature;

use App\Enums\LessonStatus;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstructorLessonTest extends TestCase
{
    use RefreshDatabase;

    private User $instructor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->instructor = User::factory()->instructor()->create();
    }

    private function slotData(array $overrides = []): array
    {
        return array_merge([
            'type' => 'parking',
            'starts_at' => now()->addDays(3)->setTime(10, 0)->format('Y-m-d\TH:i'),
            'duration_minutes' => 60,
            'location' => 'Main office',
            'vehicle' => 'Toyota Corolla',
            'price' => 20000,
        ], $overrides);
    }

    public function test_instructor_can_publish_a_slot(): void
    {
        $this->actingAs($this->instructor)
            ->post(route('instructor.lessons.store'), $this->slotData())
            ->assertRedirect(route('instructor.lessons.index'));

        $lesson = Lesson::sole();
        $this->assertSame($this->instructor->id, $lesson->instructor_id);
        $this->assertSame(LessonStatus::Available, $lesson->status);
        $this->assertSame(60, $lesson->durationInMinutes());
    }

    public function test_instructor_can_publish_a_weekly_series(): void
    {
        $this->actingAs($this->instructor)
            ->post(route('instructor.lessons.store'), $this->slotData(['repeat_weeks' => 3]))
            ->assertSessionHas('success');

        $this->assertSame(4, Lesson::count());
        $dates = Lesson::orderBy('starts_at')->pluck('starts_at');
        $this->assertSame(7.0, (float) $dates[0]->diffInDays($dates[1]));
    }

    public function test_overlapping_slots_are_refused(): void
    {
        Lesson::factory()->for($this->instructor, 'instructor')
            ->at(now()->addDays(3)->setTime(10, 30))->create();

        $this->actingAs($this->instructor)
            ->post(route('instructor.lessons.store'), $this->slotData())
            ->assertSessionHas('error');

        $this->assertSame(1, Lesson::count());
    }

    public function test_a_slot_in_the_past_is_refused(): void
    {
        $this->actingAs($this->instructor)
            ->post(route('instructor.lessons.store'), $this->slotData(['starts_at' => now()->subDay()->format('Y-m-d\TH:i')]))
            ->assertSessionHasErrors('starts_at');
    }

    public function test_instructor_can_confirm_a_pending_booking(): void
    {
        $student = User::factory()->student()->create();
        $lesson = Lesson::factory()->for($this->instructor, 'instructor')->bookedBy($student)->create();

        $this->actingAs($this->instructor)
            ->patch(route('instructor.lessons.confirm', $lesson))
            ->assertSessionHas('success');

        $this->assertSame(LessonStatus::Confirmed, $lesson->fresh()->status);
        $this->assertNotNull($lesson->fresh()->confirmed_at);
    }

    public function test_rejecting_a_booking_reopens_the_slot(): void
    {
        $student = User::factory()->student()->create();
        $lesson = Lesson::factory()->for($this->instructor, 'instructor')->bookedBy($student)->create();

        $this->actingAs($this->instructor)->patch(route('instructor.lessons.reject', $lesson));

        $lesson->refresh();
        $this->assertSame(LessonStatus::Available, $lesson->status);
        $this->assertNull($lesson->student_id);
    }

    public function test_instructor_cannot_touch_another_instructors_lessons(): void
    {
        $other = User::factory()->instructor()->create();
        $lesson = Lesson::factory()->for($other, 'instructor')
            ->bookedBy(User::factory()->student()->create())->create();

        $this->actingAs($this->instructor)->get(route('instructor.lessons.show', $lesson))->assertForbidden();
        $this->actingAs($this->instructor)->patch(route('instructor.lessons.confirm', $lesson))->assertNotFound();
        $this->assertSame(LessonStatus::Pending, $lesson->fresh()->status);
    }

    public function test_booked_slots_cannot_be_edited_or_deleted(): void
    {
        $lesson = Lesson::factory()->for($this->instructor, 'instructor')
            ->bookedBy(User::factory()->student()->create())->create();

        $this->actingAs($this->instructor)->get(route('instructor.lessons.edit', $lesson))->assertForbidden();
        $this->actingAs($this->instructor)->delete(route('instructor.lessons.destroy', $lesson))->assertSessionHas('error');
        $this->assertModelExists($lesson);
    }

    public function test_available_slots_can_be_edited_and_deleted(): void
    {
        $lesson = Lesson::factory()->for($this->instructor, 'instructor')->create();

        $this->actingAs($this->instructor)
            ->put(route('instructor.lessons.update', $lesson), $this->slotData(['duration_minutes' => 90, 'location' => 'Stadium']))
            ->assertRedirect(route('instructor.lessons.show', $lesson));
        $this->assertSame('Stadium', $lesson->fresh()->location);
        $this->assertSame(90, $lesson->fresh()->durationInMinutes());

        $this->actingAs($this->instructor)->delete(route('instructor.lessons.destroy', $lesson));
        $this->assertModelMissing($lesson);
    }

    public function test_a_lesson_can_only_be_completed_once_it_has_started(): void
    {
        $student = User::factory()->student()->create();
        $future = Lesson::factory()->for($this->instructor, 'instructor')
            ->bookedBy($student, LessonStatus::Confirmed)->create();

        $this->actingAs($this->instructor)
            ->patch(route('instructor.lessons.complete', $future), ['feedback' => 'Great work today', 'rating' => 4])
            ->assertSessionHas('error');
        $this->assertSame(LessonStatus::Confirmed, $future->fresh()->status);

        $past = Lesson::factory()->for($this->instructor, 'instructor')
            ->at(now()->subHours(2))->bookedBy($student, LessonStatus::Confirmed)->create();

        $this->actingAs($this->instructor)
            ->patch(route('instructor.lessons.complete', $past), ['feedback' => 'Great work today', 'rating' => 4])
            ->assertSessionHasNoErrors();

        $past->refresh();
        $this->assertSame(LessonStatus::Completed, $past->status);
        $this->assertSame(4, $past->rating);
        $this->assertSame(['completed' => 1, 'upcoming' => 1, 'hours' => 1.0, 'average_rating' => 4.0], $student->progressSummary());
    }

    public function test_instructor_must_give_a_reason_to_cancel(): void
    {
        $lesson = Lesson::factory()->for($this->instructor, 'instructor')
            ->bookedBy(User::factory()->student()->create(), LessonStatus::Confirmed)->create();

        $this->actingAs($this->instructor)
            ->patch(route('instructor.lessons.cancel', $lesson))
            ->assertSessionHasErrors('reason');

        $this->actingAs($this->instructor)
            ->patch(route('instructor.lessons.cancel', $lesson), ['reason' => 'Car in the garage'])
            ->assertSessionHas('success');

        $lesson->refresh();
        $this->assertSame(LessonStatus::Cancelled, $lesson->status);
        $this->assertSame($this->instructor->id, $lesson->cancelled_by);
        $this->assertNotNull($lesson->student_id, 'Student keeps the cancelled lesson in their history');
    }

    public function test_all_instructor_pages_render(): void
    {
        $student = User::factory()->student()->create();
        $lesson = Lesson::factory()->for($this->instructor, 'instructor')->bookedBy($student)->create();

        $this->actingAs($this->instructor);
        $this->get(route('instructor.dashboard'))->assertOk()->assertSee($student->name);
        $this->get(route('instructor.calendar'))->assertOk();
        $this->get(route('instructor.calendar', ['week' => $lesson->starts_at->toDateString()]))
            ->assertOk()->assertSee($student->name);
        $this->get(route('instructor.lessons.edit', Lesson::factory()->for($this->instructor, 'instructor')->create()))->assertOk();
        $this->get(route('instructor.lessons.index'))->assertOk();
        $this->get(route('instructor.lessons.create'))->assertOk();
        $this->get(route('instructor.lessons.show', $lesson))->assertOk();
        $this->get(route('instructor.students.index'))->assertOk()->assertSee($student->name);
        $this->get(route('instructor.students.show', $student))->assertOk();
        $this->get(route('profile.edit'))->assertOk();
    }
}

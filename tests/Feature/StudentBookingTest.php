<?php

namespace Tests\Feature;

use App\Enums\LessonStatus;
use App\Exceptions\SchedulingException;
use App\Models\Lesson;
use App\Models\User;
use App\Services\LessonService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentBookingTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->student = User::factory()->student()->create();
    }

    public function test_student_sees_only_bookable_slots(): void
    {
        $open = Lesson::factory()->create(['location' => 'Open Slot Place']);
        Lesson::factory()->bookedBy(User::factory()->student()->create())->create(['location' => 'Taken Slot Place']);
        Lesson::factory()->at(now()->subDay())->create(['location' => 'Past Slot Place']);

        $this->actingAs($this->student)->get(route('student.book.index'))
            ->assertOk()
            ->assertSee('Open Slot Place')
            ->assertDontSee('Taken Slot Place')
            ->assertDontSee('Past Slot Place');
    }

    public function test_student_can_book_an_available_slot(): void
    {
        $lesson = Lesson::factory()->create();

        $this->actingAs($this->student)
            ->post(route('student.book.store', $lesson), ['notes' => 'Roundabouts please'])
            ->assertRedirect(route('student.lessons.index'));

        $lesson->refresh();
        $this->assertSame($this->student->id, $lesson->student_id);
        $this->assertSame(LessonStatus::Pending, $lesson->status);
        $this->assertSame('Roundabouts please', $lesson->student_notes);
    }

    public function test_a_slot_cannot_be_booked_twice(): void
    {
        $lesson = Lesson::factory()->bookedBy(User::factory()->student()->create())->create();

        $this->actingAs($this->student)
            ->post(route('student.book.store', $lesson))
            ->assertSessionHas('error', 'Sorry, this slot is no longer available.');

        $this->assertNotSame($this->student->id, $lesson->fresh()->student_id);
    }

    public function test_the_service_re_checks_availability_inside_the_transaction(): void
    {
        // Simulates two students racing for the same slot with a stale model.
        $lesson = Lesson::factory()->create();
        $stale = Lesson::find($lesson->id);

        app(LessonService::class)->book($lesson, User::factory()->student()->create());

        $this->expectException(SchedulingException::class);
        app(LessonService::class)->book($stale, $this->student);
    }

    public function test_student_cannot_book_two_lessons_at_the_same_time(): void
    {
        $start = now()->addDays(4)->setTime(9, 0);
        Lesson::factory()->at($start)->bookedBy($this->student)->create();
        $clash = Lesson::factory()->at($start->copy()->addMinutes(30))->create();

        $this->actingAs($this->student)
            ->post(route('student.book.store', $clash))
            ->assertSessionHas('error', 'You already have another lesson booked at this time.');

        $this->assertNull($clash->fresh()->student_id);
    }

    public function test_student_can_cancel_more_than_24_hours_ahead_and_the_slot_reopens(): void
    {
        $lesson = Lesson::factory()->at(now()->addDays(3))->bookedBy($this->student, LessonStatus::Confirmed)->create();

        $this->actingAs($this->student)
            ->patch(route('student.lessons.cancel', $lesson))
            ->assertRedirect(route('student.lessons.index'));

        $lesson->refresh();
        $this->assertSame(LessonStatus::Available, $lesson->status);
        $this->assertNull($lesson->student_id);
    }

    public function test_student_cannot_cancel_within_24_hours(): void
    {
        $lesson = Lesson::factory()->at(now()->addHours(5))->bookedBy($this->student, LessonStatus::Confirmed)->create();

        $this->actingAs($this->student)
            ->patch(route('student.lessons.cancel', $lesson))
            ->assertSessionHas('error');

        $this->assertSame(LessonStatus::Confirmed, $lesson->fresh()->status);
    }

    public function test_student_cannot_see_or_cancel_someone_elses_lesson(): void
    {
        $lesson = Lesson::factory()->bookedBy(User::factory()->student()->create())->create();

        $this->actingAs($this->student)->get(route('student.lessons.show', $lesson))->assertForbidden();
        $this->actingAs($this->student)->patch(route('student.lessons.cancel', $lesson))->assertNotFound();
    }

    public function test_all_student_pages_render(): void
    {
        $lesson = Lesson::factory()->bookedBy($this->student)->create();

        $this->actingAs($this->student);
        $this->get(route('student.dashboard'))->assertOk();
        $this->get(route('student.book.index'))->assertOk();
        $this->get(route('student.lessons.index'))->assertOk()->assertSee($lesson->instructor->name);
        $this->get(route('student.lessons.index', ['tab' => 'history']))->assertOk();
        $this->get(route('student.lessons.show', $lesson))->assertOk();
    }
}

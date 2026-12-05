<?php

namespace Tests\Feature;

use App\Enums\LessonStatus;
use App\Models\Lesson;
use App\Models\User;
use App\Notifications\LessonRescheduled;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RescheduleTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private User $instructor;

    private Lesson $booked;

    protected function setUp(): void
    {
        parent::setUp();
        $this->student = User::factory()->student()->create();
        $this->instructor = User::factory()->instructor()->create();
        $this->booked = Lesson::factory()->for($this->instructor, 'instructor')
            ->at(now()->addDays(3)->setTime(9, 0))
            ->bookedBy($this->student, LessonStatus::Confirmed)
            ->create(['student_notes' => 'Roundabouts please']);
    }

    public function test_student_moves_a_booking_to_another_slot_of_the_same_instructor(): void
    {
        Notification::fake();
        $target = Lesson::factory()->for($this->instructor, 'instructor')->at(now()->addDays(4)->setTime(14, 0))->create();

        $this->actingAs($this->student)->get(route('student.lessons.reschedule', $this->booked))
            ->assertOk()->assertSee('Move here');

        $this->actingAs($this->student)
            ->post(route('student.lessons.reschedule.store', [$this->booked, $target]))
            ->assertRedirect(route('student.lessons.show', $target));

        $this->booked->refresh();
        $target->refresh();
        $this->assertSame(LessonStatus::Available, $this->booked->status);
        $this->assertNull($this->booked->student_id);
        $this->assertSame($this->student->id, $target->student_id);
        $this->assertSame(LessonStatus::Pending, $target->status, 'The instructor must confirm the new time');
        $this->assertSame('Roundabouts please', $target->student_notes);

        Notification::assertSentTo($this->instructor, LessonRescheduled::class,
            fn (LessonRescheduled $n) => str_contains($n->message(), $this->booked->starts_at->format('D d M')));
    }

    public function test_cannot_move_to_another_instructor_or_a_taken_slot(): void
    {
        $otherInstructorSlot = Lesson::factory()->at(now()->addDays(5))->create();
        $taken = Lesson::factory()->for($this->instructor, 'instructor')->at(now()->addDays(6))
            ->bookedBy(User::factory()->student()->create())->create();

        $this->actingAs($this->student)
            ->post(route('student.lessons.reschedule.store', [$this->booked, $otherInstructorSlot]))
            ->assertSessionHas('error');
        $this->actingAs($this->student)
            ->post(route('student.lessons.reschedule.store', [$this->booked, $taken]))
            ->assertSessionHas('error');

        $this->assertSame($this->student->id, $this->booked->fresh()->student_id, 'Original booking is untouched');
    }

    public function test_slots_clashing_with_other_bookings_are_hidden_and_refused(): void
    {
        $otherBooking = Lesson::factory()->at(now()->addDays(4)->setTime(10, 0))
            ->bookedBy($this->student, LessonStatus::Confirmed)->create();
        $clashing = Lesson::factory()->for($this->instructor, 'instructor')
            ->at(now()->addDays(4)->setTime(10, 30))->create(['location' => 'Clashing Place']);

        $this->actingAs($this->student)->get(route('student.lessons.reschedule', $this->booked))
            ->assertOk()->assertDontSee('Clashing Place');

        $this->actingAs($this->student)
            ->post(route('student.lessons.reschedule.store', [$this->booked, $clashing]))
            ->assertSessionHas('error', 'You already have another lesson booked at that time.');
        $this->assertNotNull($otherBooking->fresh()->student_id);
    }

    public function test_the_24_hour_rule_and_ownership_apply(): void
    {
        $soon = Lesson::factory()->for($this->instructor, 'instructor')->at(now()->addHours(5))
            ->bookedBy($this->student, LessonStatus::Confirmed)->create();
        $target = Lesson::factory()->for($this->instructor, 'instructor')->at(now()->addDays(8))->create();

        $this->actingAs($this->student)->get(route('student.lessons.reschedule', $soon))->assertForbidden();
        $this->actingAs($this->student)->post(route('student.lessons.reschedule.store', [$soon, $target]))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'rescheduled'));

        $this->actingAs(User::factory()->student()->create())
            ->get(route('student.lessons.reschedule', $this->booked))->assertNotFound();
    }

    public function test_reschedule_over_the_api(): void
    {
        $target = Lesson::factory()->for($this->instructor, 'instructor')->at(now()->addDays(7))->create();
        Sanctum::actingAs($this->student);

        $this->postJson("/api/v1/lessons/{$this->booked->id}/reschedule", ['slot_id' => $target->id])
            ->assertOk()
            ->assertJsonPath('data.id', $target->id)
            ->assertJsonPath('data.status', 'pending');
    }
}

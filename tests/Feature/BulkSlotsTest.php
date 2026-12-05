<?php

namespace Tests\Feature;

use App\Models\Lesson;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BulkSlotsTest extends TestCase
{
    use RefreshDatabase;

    private User $instructor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->instructor = User::factory()->instructor()->create();
        // A fixed Monday so weekday maths is predictable.
        $this->travelTo(Carbon::parse('2027-03-01 06:00'));
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'type' => 'beginner',
            'from' => '2027-03-01',   // Monday
            'to' => '2027-03-14',     // Sunday, two weeks later
            'weekdays' => [1, 3, 5],  // Mon, Wed, Fri
            'times' => ['08:00', '14:00'],
            'duration_minutes' => 60,
            'location' => 'Main office',
            'price' => 20000,
        ], $overrides);
    }

    public function test_instructor_publishes_every_weekday_and_time_in_the_period(): void
    {
        $this->actingAs($this->instructor)->get(route('instructor.lessons.bulk'))->assertOk()->assertSee('slots will be created');

        $this->actingAs($this->instructor)
            ->post(route('instructor.lessons.bulk.store'), $this->payload())
            ->assertRedirect()
            ->assertSessionHas('success', '12 slots published.');

        // 2 weeks × 3 days × 2 times
        $this->assertSame(12, Lesson::count());
        $this->assertSame(
            [1, 3, 5],
            Lesson::all()->map(fn ($l) => $l->starts_at->isoWeekday())->unique()->sort()->values()->all(),
        );
        $this->assertTrue(Lesson::all()->every(fn ($l) => $l->durationInMinutes() === 60 && $l->instructor_id === $this->instructor->id));
    }

    public function test_overlapping_and_past_times_are_skipped_not_fatal(): void
    {
        $this->travelTo(Carbon::parse('2027-03-01 09:00')); // Monday 08:00 is already past
        Lesson::factory()->for($this->instructor, 'instructor')->at(Carbon::parse('2027-03-03 14:30'))->create(); // clashes Wed 14:00

        $this->actingAs($this->instructor)
            ->post(route('instructor.lessons.bulk.store'), $this->payload(['to' => '2027-03-07']))
            ->assertSessionHas('success', '4 slots published, 2 skipped because they were in the past or overlapped another lesson.');

        $this->assertSame(5, Lesson::count()); // 4 new + the existing one
    }

    public function test_validation_limits(): void
    {
        $this->actingAs($this->instructor)
            ->post(route('instructor.lessons.bulk.store'), $this->payload(['weekdays' => [], 'times' => ['03:00']]))
            ->assertSessionHasErrors(['weekdays', 'times.0']);

        $this->actingAs($this->instructor)
            ->post(route('instructor.lessons.bulk.store'), $this->payload(['to' => '2027-06-30']))
            ->assertSessionHasErrors('to');

        $this->actingAs($this->instructor)
            ->post(route('instructor.lessons.bulk.store'), $this->payload([
                'to' => '2027-04-25',
                'weekdays' => [1, 2, 3, 4, 5, 6, 7],
                'times' => ['07:00', '08:00', '09:00', '10:00', '11:00'],
            ]))
            ->assertSessionHas('error');

        $this->assertSame(0, Lesson::count());
    }

    public function test_students_cannot_bulk_create(): void
    {
        $this->actingAs(User::factory()->student()->create())
            ->post(route('instructor.lessons.bulk.store'), $this->payload())
            ->assertForbidden();
    }
}

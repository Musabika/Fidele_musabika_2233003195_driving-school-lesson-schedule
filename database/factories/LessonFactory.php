<?php

namespace Database\Factories;

use App\Enums\LessonStatus;
use App\Enums\LessonType;
use App\Models\Lesson;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lesson>
 */
class LessonFactory extends Factory
{
    public function definition(): array
    {
        $start = now()->addDays(fake()->numberBetween(2, 20))
            ->setTime(fake()->numberBetween(7, 17), 0);

        return [
            'instructor_id' => User::factory()->instructor(),
            'type' => fake()->randomElement(LessonType::cases()),
            'starts_at' => $start,
            'ends_at' => $start->copy()->addMinutes(60),
            'location' => fake()->randomElement(['Main Office - Kicukiro', 'Nyamirambo Stadium', 'Remera Parking Lot', 'Kimironko Market']),
            'vehicle' => fake()->randomElement(['Toyota Corolla (manual)', 'Suzuki Swift (automatic)', 'Toyota Vitz (manual)']),
            'price' => fake()->randomElement([15000, 20000, 25000]),
        ];
    }

    public function at(\DateTimeInterface $start, int $minutes = 60): static
    {
        return $this->state(fn () => [
            'starts_at' => $start,
            'ends_at' => Carbon::instance($start)->addMinutes($minutes),
        ]);
    }

    public function bookedBy(User $student, LessonStatus $status = LessonStatus::Pending): static
    {
        return $this->afterMaking(function (Lesson $lesson) use ($student, $status) {
            $lesson->student_id = $student->id;
            $lesson->status = $status;
            $lesson->booked_at = now();
            if ($status === LessonStatus::Confirmed || $status === LessonStatus::Completed) {
                $lesson->confirmed_at = now();
            }
        });
    }
}

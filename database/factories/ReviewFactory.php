<?php

namespace Database\Factories;

use App\Enums\LessonStatus;
use App\Models\Lesson;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'rating' => fake()->numberBetween(3, 5),
            'comment' => fake()->randomElement([
                'Very patient and explains everything clearly.',
                'Great lesson, I feel much more confident now.',
                'Punctual and professional. Highly recommended!',
                'Helpful tips for the driving test.',
            ]),
        ];
    }

    /** Review a completed lesson (creates one if none is given). */
    public function forLesson(?Lesson $lesson = null): static
    {
        return $this->state(function () use ($lesson) {
            $lesson ??= Lesson::factory()->at(now()->subDays(2))
                ->bookedBy(User::factory()->student()->create(), LessonStatus::Completed)
                ->create();

            return [
                'lesson_id' => $lesson->id,
                'student_id' => $lesson->student_id,
                'instructor_id' => $lesson->instructor_id,
            ];
        });
    }
}

<?php

namespace App\Services;

use App\Models\Lesson;
use App\Models\Review;
use App\Models\User;
use App\Notifications\ReviewReceived;
use App\Support\Activity;

class ReviewService
{
    /** Create the review for a lesson, or update it if the student already wrote one. */
    public function save(Lesson $lesson, int $rating, ?string $comment): Review
    {
        $review = $lesson->review()->firstOrNew();
        $isNew = ! $review->exists;

        $review->fill(['rating' => $rating, 'comment' => $comment]);
        $review->forceFill([
            'student_id' => $lesson->student_id,
            'instructor_id' => $lesson->instructor_id,
        ])->save();

        if ($isNew) {
            $lesson->instructor->notify(new ReviewReceived($lesson, $lesson->student));
        }

        Activity::log('review.'.($isNew ? 'created' : 'updated'),
            "{$lesson->student?->name} ".($isNew ? 'rated' : 'updated their rating of')." {$lesson->instructor->name} {$rating}/5",
            $lesson, ['rating' => $rating], $lesson->student);

        return $review;
    }

    /** @return array{average: float|null, count: int, breakdown: array<int, int>} */
    public function summaryFor(User $instructor): array
    {
        $counts = $instructor->receivedReviews()
            ->selectRaw('rating, count(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        $count = (int) $counts->sum();

        return [
            'average' => $count ? round($counts->map(fn ($total, $rating) => $total * $rating)->sum() / $count, 1) : null,
            'count' => $count,
            'breakdown' => collect([5, 4, 3, 2, 1])->mapWithKeys(fn ($r) => [$r => (int) ($counts[$r] ?? 0)])->all(),
        ];
    }
}

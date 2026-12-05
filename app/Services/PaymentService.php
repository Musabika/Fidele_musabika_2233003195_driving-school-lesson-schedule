<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Models\Lesson;
use App\Models\User;
use App\Notifications\PaymentRecorded;

class PaymentService
{
    public function markPaid(Lesson $lesson, PaymentMethod $method, ?string $reference, User $by): Lesson
    {
        $lesson->forceFill([
            'paid_at' => now(),
            'payment_method' => $method,
            'payment_reference' => $reference,
            'payment_recorded_by' => $by->id,
        ])->save();

        $lesson->student?->notify(new PaymentRecorded($lesson, $by));

        return $lesson;
    }

    /** Undo a payment recorded by mistake. */
    public function markUnpaid(Lesson $lesson): Lesson
    {
        $lesson->forceFill([
            'paid_at' => null,
            'payment_method' => null,
            'payment_reference' => null,
            'payment_recorded_by' => null,
        ])->save();

        return $lesson;
    }

    /** @return array{due: float, paid: float, unpaid_count: int} */
    public function summaryFor(User $student): array
    {
        $booked = $student->bookedLessons();

        return [
            'due' => (float) (clone $booked)->unpaid()->sum('price'),
            'paid' => (float) (clone $booked)->whereNotNull('paid_at')->sum('price'),
            'unpaid_count' => (clone $booked)->unpaid()->count(),
        ];
    }
}

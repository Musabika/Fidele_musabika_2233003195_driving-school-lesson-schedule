<?php

namespace App\Support;

use App\Models\Lesson;

/** The column layout of every lesson CSV export (admin + instructor). */
class LessonCsvColumns
{
    /** @return array<string, callable(Lesson): mixed> */
    public static function all(): array
    {
        return [
            'Lesson ID' => fn (Lesson $l) => $l->id,
            'Date' => fn (Lesson $l) => $l->starts_at->format('Y-m-d'),
            'Start' => fn (Lesson $l) => $l->starts_at->format('H:i'),
            'End' => fn (Lesson $l) => $l->ends_at->format('H:i'),
            'Duration (min)' => fn (Lesson $l) => $l->durationInMinutes(),
            'Type' => fn (Lesson $l) => $l->type->label(),
            'Status' => fn (Lesson $l) => $l->status->label(),
            'Instructor' => fn (Lesson $l) => $l->instructor?->name,
            'Student' => fn (Lesson $l) => $l->student?->name,
            'Student email' => fn (Lesson $l) => $l->student?->email,
            'Student phone' => fn (Lesson $l) => $l->student?->phone,
            'Location' => fn (Lesson $l) => $l->location,
            'Vehicle' => fn (Lesson $l) => $l->vehicle,
            'Price ('.config('driving.currency').')' => fn (Lesson $l) => (int) $l->price,
            'Paid' => fn (Lesson $l) => $l->isPaid(),
            'Paid at' => fn (Lesson $l) => $l->paid_at,
            'Payment method' => fn (Lesson $l) => $l->payment_method?->label(),
            'Payment reference' => fn (Lesson $l) => $l->payment_reference,
            'Skill rating (1-5)' => fn (Lesson $l) => $l->rating,
            'Student review (1-5)' => fn (Lesson $l) => $l->review?->rating,
            'Booked at' => fn (Lesson $l) => $l->booked_at,
            'Confirmed at' => fn (Lesson $l) => $l->confirmed_at,
            'Completed at' => fn (Lesson $l) => $l->completed_at,
            'Cancelled at' => fn (Lesson $l) => $l->cancelled_at,
            'Cancellation reason' => fn (Lesson $l) => $l->cancellation_reason,
        ];
    }
}

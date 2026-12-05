<?php

namespace App\Http\Resources;

use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Lesson */
class LessonResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();

        return [
            'id' => $this->id,
            'type' => ['value' => $this->type->value, 'label' => $this->type->label()],
            'status' => $this->status->value,
            'starts_at' => $this->starts_at->toIso8601String(),
            'ends_at' => $this->ends_at->toIso8601String(),
            'duration_minutes' => $this->durationInMinutes(),
            'location' => $this->location,
            'vehicle' => $this->vehicle,
            'price' => (float) $this->price,
            'payment' => $this->student_id ? [
                'paid' => $this->isPaid(),
                'paid_at' => $this->paid_at?->toIso8601String(),
                'method' => $this->payment_method?->value,
                'receipt_number' => $this->isPaid() ? $this->receiptNumber() : null,
            ] : null,
            'instructor' => $this->whenLoaded('instructor', fn () => new UserResource($this->instructor)),
            'student' => $this->whenLoaded('student', fn () => $this->student ? new UserResource($this->student) : null),
            'student_notes' => $this->student_notes,
            'instructor_feedback' => $this->instructor_feedback,
            'rating' => $this->rating, // instructor's skill rating of the student
            'review' => $this->whenLoaded('review', fn () => $this->review ? [
                'rating' => $this->review->rating, // student's rating of the instructor
                'comment' => $this->review->comment,
                'created_at' => $this->review->created_at->toIso8601String(),
            ] : null),
            'cancellation_reason' => $this->cancellation_reason,
            'booked_at' => $this->booked_at?->toIso8601String(),
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            // What the current user is allowed to do next — handy for any client UI.
            'can' => $user ? [
                'book' => $user->can('book', $this->resource),
                'cancel' => $user->can('cancel', $this->resource),
                'update' => $user->can('update', $this->resource),
                'confirm' => $user->can('confirm', $this->resource),
                'complete' => $user->can('complete', $this->resource),
            ] : null,
        ];
    }
}

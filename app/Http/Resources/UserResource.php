<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role->value,
            'phone' => $this->phone,
            'license_number' => $this->license_number,
            'bio' => $this->when($this->isInstructor(), $this->bio),
            // Present when the query loaded review aggregates (e.g. GET /instructors).
            'average_rating' => $this->when(
                array_key_exists('received_reviews_avg_rating', $this->resource->getAttributes()),
                fn () => $this->received_reviews_avg_rating ? round((float) $this->received_reviews_avg_rating, 1) : null,
            ),
            'reviews_count' => $this->whenCounted('receivedReviews'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

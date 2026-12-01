<?php

namespace App\Models;

use Database\Factories\ReviewFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A student's rating (1-5) and comment about the instructor of a completed lesson. */
class Review extends Model
{
    /** @use HasFactory<ReviewFactory> */
    use HasFactory;

    protected $fillable = ['rating', 'comment'];

    protected function casts(): array
    {
        return ['rating' => 'integer'];
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    /** "Eric M." — reviews are shown to other students without full surnames. */
    public function authorDisplayName(): string
    {
        // Ignore titles such as "Mr.", "Dr." or "Prof." so they never count as the first name.
        $parts = array_values(array_filter(
            preg_split('/\s+/', trim((string) $this->student?->name)) ?: [],
            fn (string $part) => ! str_ends_with($part, '.'),
        ));
        $first = $parts[0] ?? 'Student';
        $last = count($parts) > 1 ? ' '.mb_substr(end($parts), 0, 1).'.' : '';

        return $first.$last;
    }
}

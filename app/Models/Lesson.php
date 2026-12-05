<?php

namespace App\Models;

use App\Enums\LessonStatus;
use App\Enums\LessonType;
use App\Enums\PaymentMethod;
use Carbon\CarbonInterface;
use Database\Factories\LessonFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Lesson extends Model
{
    /** @use HasFactory<LessonFactory> */
    use HasFactory;

    /** Students must cancel at least this many hours before a lesson. */
    public const STUDENT_CANCELLATION_HOURS = 24;

    protected $fillable = [
        'instructor_id',
        'type',
        'starts_at',
        'ends_at',
        'location',
        'vehicle',
        'price',
    ];

    protected $attributes = [
        'status' => 'available',
    ];

    protected function casts(): array
    {
        return [
            'type' => LessonType::class,
            'status' => LessonStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'price' => 'decimal:2',
            'rating' => 'integer',
            'booked_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'paid_at' => 'datetime',
            'payment_method' => PaymentMethod::class,
        ];
    }

    public function isPaid(): bool
    {
        return $this->paid_at !== null;
    }

    /** Booked lessons that still have to be paid (cancelled lessons are never owed). */
    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->whereNull('paid_at')
            ->whereNotNull('student_id')
            ->whereIn('status', [LessonStatus::Pending, LessonStatus::Confirmed, LessonStatus::Completed]);
    }

    /** Receipt number shown on the printable receipt, e.g. R-2026-000042. */
    public function receiptNumber(): string
    {
        return sprintf('R-%s-%06d', ($this->paid_at ?? now())->format('Y'), $this->id);
    }

    /* ----------------------------------------------------------------- */
    /* Relationships */
    /* ----------------------------------------------------------------- */

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function paymentRecorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payment_recorded_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /** The student's review of the instructor for this lesson. */
    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    /* ----------------------------------------------------------------- */
    /* Scopes */
    /* ----------------------------------------------------------------- */

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('starts_at', '>', now())->orderBy('starts_at');
    }

    public function scopePast(Builder $query): Builder
    {
        return $query->where('starts_at', '<=', now())->orderByDesc('starts_at');
    }

    public function scopeStatus(Builder $query, LessonStatus|array $status): Builder
    {
        return is_array($status)
            ? $query->whereIn('status', $status)
            : $query->where('status', $status);
    }

    /** Slots that a student may still book. */
    public function scopeBookable(Builder $query): Builder
    {
        return $query->where('status', LessonStatus::Available)
            ->whereNull('student_id')
            ->where('starts_at', '>', now())
            ->whereHas('instructor', fn (Builder $q) => $q->where('is_active', true));
    }

    /** Eager-load the instructor together with their average student review. */
    public function scopeWithInstructorRating(Builder $query): Builder
    {
        return $query->with(['instructor' => fn ($q) => $q->withAvg('receivedReviews', 'rating')]);
    }

    /** Lessons whose time range intersects [$start, $end). */
    public function scopeOverlapping(Builder $query, CarbonInterface $start, CarbonInterface $end): Builder
    {
        return $query->where('starts_at', '<', $end)->where('ends_at', '>', $start);
    }

    /** Apply the optional filters coming from a listing page / API query. */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['status'] ?? null, fn (Builder $q, $s) => $q->where('status', $s))
            ->when($filters['type'] ?? null, fn (Builder $q, $t) => $q->where('type', $t))
            ->when($filters['instructor_id'] ?? null, fn (Builder $q, $id) => $q->where('instructor_id', $id))
            ->when($filters['date'] ?? null, fn (Builder $q, $d) => $q->whereDate('starts_at', $d))
            ->when($filters['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('starts_at', '>=', $d))
            ->when($filters['to'] ?? null, fn (Builder $q, $d) => $q->whereDate('starts_at', '<=', $d));
    }

    /* ----------------------------------------------------------------- */
    /* Helpers */
    /* ----------------------------------------------------------------- */

    public function durationInMinutes(): int
    {
        return (int) $this->starts_at->diffInMinutes($this->ends_at);
    }

    public function hasStarted(): bool
    {
        return $this->starts_at->isPast();
    }

    public function isBookable(): bool
    {
        return $this->status === LessonStatus::Available
            && $this->student_id === null
            && ! $this->hasStarted()
            && (bool) $this->instructor?->is_active;
    }

    public function studentCanStillCancel(): bool
    {
        return now()->diffInHours($this->starts_at, false) >= self::STUDENT_CANCELLATION_HOURS;
    }
}

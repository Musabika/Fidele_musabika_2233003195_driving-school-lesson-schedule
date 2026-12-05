<?php

namespace App\Services;

use App\Enums\LessonStatus;
use App\Exceptions\SchedulingException;
use App\Http\Requests\Lesson\BulkLessonRequest;
use App\Models\Lesson;
use App\Models\User;
use App\Notifications\LessonCancelled;
use App\Notifications\LessonCompleted;
use App\Notifications\LessonConfirmed;
use App\Notifications\LessonDeclined;
use App\Notifications\LessonRequested;
use App\Notifications\LessonRescheduled;
use App\Support\Activity;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * All state transitions of a lesson live here so that the web controllers
 * and the API controllers share exactly the same business rules.
 *
 *   available --book--> pending --confirm--> confirmed --complete--> completed
 *       ^                  |                     |
 *       +-----reject-------+                     |
 *       +-----student cancels (>= 24h before)----+
 *   any active state --instructor cancels--> cancelled
 */
class LessonService
{
    /**
     * Publish one slot, or a weekly series of slots when $repeatWeeks > 0.
     *
     * @param  array{type:string, starts_at:string, duration_minutes:int, location:string, vehicle?:string|null, price?:numeric|null, repeat_weeks?:int|null}  $data
     * @return Collection<int, Lesson>
     */
    public function createSlots(User $instructor, array $data): Collection
    {
        $start = Carbon::parse($data['starts_at']);
        $duration = (int) $data['duration_minutes'];
        $repeat = (int) ($data['repeat_weeks'] ?? 0);

        $slots = DB::transaction(function () use ($instructor, $data, $start, $duration, $repeat) {
            $created = collect();

            for ($week = 0; $week <= $repeat; $week++) {
                $slotStart = $start->copy()->addWeeks($week);
                $slotEnd = $slotStart->copy()->addMinutes($duration);

                $this->ensureInstructorIsFree($instructor, $slotStart, $slotEnd);

                $created->push($instructor->teachingLessons()->create([
                    'type' => $data['type'],
                    'starts_at' => $slotStart,
                    'ends_at' => $slotEnd,
                    'location' => $data['location'],
                    'vehicle' => $data['vehicle'] ?? null,
                    'price' => $data['price'] ?? 0,
                ]));
            }

            return $created;
        });

        Activity::log('lesson.published', $slots->count() === 1
            ? "{$instructor->name} published ".Activity::lessonLabel($slots->first())
            : "{$instructor->name} published {$slots->count()} weekly slots from ".$slots->first()->starts_at->format('D d M H:i'),
            $slots->first(), ['count' => $slots->count()], $instructor);

        return $slots;
    }

    /**
     * Publish many slots at once: every chosen weekday between two dates,
     * at every chosen start time. Times that are in the past or overlap an
     * existing lesson (or another slot of the same batch) are skipped
     * instead of failing the whole batch.
     *
     * @param  array{type:string, from:string, to:string, weekdays:list<int|string>, times:list<string>, duration_minutes:int, location:string, vehicle?:string|null, price?:numeric|null}  $data
     * @return array{created: Collection<int, Lesson>, skipped: list<string>}
     */
    public function createBulk(User $instructor, array $data): array
    {
        $weekdays = array_map('intval', $data['weekdays']);
        $times = collect($data['times'])->unique()->sort()->values();
        $duration = (int) $data['duration_minutes'];

        $candidates = collect(CarbonPeriod::create(Carbon::parse($data['from'])->startOfDay(), Carbon::parse($data['to'])->startOfDay()))
            ->filter(fn (Carbon $day) => in_array($day->isoWeekday(), $weekdays, true))
            ->flatMap(fn (Carbon $day) => $times->map(fn (string $time) => $day->copy()->setTimeFromTimeString($time)));

        if ($candidates->count() > BulkLessonRequest::MAX_SLOTS) {
            throw new SchedulingException('That would create '.$candidates->count().' slots. Please choose at most '.BulkLessonRequest::MAX_SLOTS.' at a time.');
        }

        $result = DB::transaction(function () use ($instructor, $data, $candidates, $duration) {
            $created = collect();
            $skipped = [];

            foreach ($candidates as $start) {
                $end = $start->copy()->addMinutes($duration);

                try {
                    $this->ensureInstructorIsFree($instructor, $start, $end);
                } catch (SchedulingException) {
                    $skipped[] = $start->format('D d M H:i');

                    continue;
                }

                $created->push($instructor->teachingLessons()->create([
                    'type' => $data['type'],
                    'starts_at' => $start,
                    'ends_at' => $end,
                    'location' => $data['location'],
                    'vehicle' => $data['vehicle'] ?? null,
                    'price' => $data['price'] ?? 0,
                ]));
            }

            return ['created' => $created, 'skipped' => $skipped];
        });

        Activity::log('lesson.published', "{$instructor->name} published {$result['created']->count()} slots in bulk ({$data['from']} to {$data['to']})",
            $result['created']->first(), ['count' => $result['created']->count(), 'skipped' => count($result['skipped'])], $instructor);

        return $result;
    }

    public function updateSlot(Lesson $lesson, array $data): Lesson
    {
        $start = Carbon::parse($data['starts_at']);
        $end = $start->copy()->addMinutes((int) $data['duration_minutes']);

        $this->ensureInstructorIsFree($lesson->instructor, $start, $end, ignoreId: $lesson->id);

        $lesson->update([
            'type' => $data['type'],
            'starts_at' => $start,
            'ends_at' => $end,
            'location' => $data['location'],
            'vehicle' => $data['vehicle'] ?? null,
            'price' => $data['price'] ?? 0,
        ]);

        Activity::log('lesson.updated', "{$lesson->instructor->name} edited the slot ".Activity::lessonLabel($lesson), $lesson);

        return $lesson;
    }

    /** Delete an open slot (policy ensures nobody booked it). */
    public function deleteSlot(Lesson $lesson): void
    {
        $label = Activity::lessonLabel($lesson);
        $lesson->delete();

        Activity::log('lesson.deleted', "{$lesson->instructor->name} deleted the open slot {$label}", properties: ['lesson_id' => $lesson->id]);
    }

    /**
     * Student books an available slot. The row is locked so two students
     * clicking "Book" at the same moment cannot both get it.
     */
    public function book(Lesson $lesson, User $student, ?string $notes = null): Lesson
    {
        $booked = DB::transaction(function () use ($lesson, $student, $notes) {
            /** @var Lesson $fresh */
            $fresh = Lesson::query()->lockForUpdate()->findOrFail($lesson->id);

            if (! $fresh->isBookable()) {
                throw new SchedulingException('Sorry, this slot is no longer available.');
            }

            $clash = $student->bookedLessons()
                ->status(LessonStatus::active())
                ->overlapping($fresh->starts_at, $fresh->ends_at)
                ->exists();

            if ($clash) {
                throw new SchedulingException('You already have another lesson booked at this time.');
            }

            $fresh->forceFill([
                'student_id' => $student->id,
                'status' => LessonStatus::Pending,
                'student_notes' => $notes,
                'booked_at' => now(),
            ])->save();

            return $fresh;
        });

        // Notify only once the booking is safely committed.
        $booked->instructor->notify(new LessonRequested($booked, $student));
        Activity::log('lesson.booked', "{$student->name} requested ".Activity::lessonLabel($booked)." with {$booked->instructor->name}", $booked, actor: $student);

        return $booked;
    }

    /**
     * Move a student's booking to another open slot of the same instructor.
     * Both rows are locked, so the new slot cannot be taken in between and
     * the student never ends up with zero or two bookings. The new booking
     * goes back to "pending" so the instructor confirms the new time.
     */
    public function reschedule(Lesson $from, Lesson $to, User $student): Lesson
    {
        $previousTime = $from->starts_at->format('D d M').' at '.$from->starts_at->format('H:i');

        $moved = DB::transaction(function () use ($from, $to, $student) {
            // Lock in id order so two concurrent moves cannot deadlock.
            $locked = Lesson::query()->whereKey([$from->id, $to->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $old = $locked[$from->id];
            $new = $locked[$to->id];

            if ($new->instructor_id !== $old->instructor_id) {
                throw new SchedulingException('You can only move a lesson to another slot of the same instructor.');
            }

            if (! $new->isBookable()) {
                throw new SchedulingException('Sorry, that slot is no longer available.');
            }

            $clash = $student->bookedLessons()
                ->status(LessonStatus::active())
                ->whereKeyNot($old->id)
                ->overlapping($new->starts_at, $new->ends_at)
                ->exists();

            if ($clash) {
                throw new SchedulingException('You already have another lesson booked at that time.');
            }

            // Notes and any payment already made move with the booking.
            $carried = $old->only(['student_notes', 'paid_at', 'payment_method', 'payment_reference', 'payment_recorded_by']);
            $this->releaseSlot($old);

            $new->forceFill([
                'student_id' => $student->id,
                'status' => LessonStatus::Pending,
                'booked_at' => now(),
                ...$carried,
            ])->save();

            return $new;
        });

        $moved->instructor->notify(new LessonRescheduled($moved, $student, $previousTime));
        Activity::log('lesson.rescheduled', "{$student->name} moved a lesson from {$previousTime} to ".$moved->starts_at->format('D d M H:i'), $moved, ['from_lesson_id' => $from->id], $student);

        return $moved;
    }

    public function confirm(Lesson $lesson): Lesson
    {
        $lesson->forceFill([
            'status' => LessonStatus::Confirmed,
            'confirmed_at' => now(),
        ])->save();

        $lesson->student?->notify(new LessonConfirmed($lesson, $lesson->instructor));
        Activity::log('lesson.confirmed', "{$lesson->instructor->name} confirmed ".Activity::lessonLabel($lesson)." for {$lesson->student?->name}", $lesson);

        return $lesson;
    }

    /** Instructor declines a booking request: the slot becomes available again. */
    public function reject(Lesson $lesson): Lesson
    {
        $student = $lesson->student;
        $snapshot = clone $lesson;

        $this->releaseSlot($lesson);

        $student?->notify(new LessonDeclined($snapshot, $lesson->instructor));
        Activity::log('lesson.declined', "{$lesson->instructor->name} declined {$student?->name}'s request for ".Activity::lessonLabel($snapshot), $lesson);

        return $lesson;
    }

    public function cancel(Lesson $lesson, User $by, ?string $reason = null): Lesson
    {
        $student = $lesson->student;
        $instructor = $lesson->instructor;
        $snapshot = clone $lesson;

        if ($by->isStudent()) {
            // The student gives the slot back; the instructor keeps it published.
            $this->releaseSlot($lesson);
            $instructor->notify(new LessonCancelled($snapshot, $by, $reason));
            Activity::log('lesson.cancelled', "{$by->name} cancelled their booking for ".Activity::lessonLabel($snapshot), $lesson, array_filter(['reason' => $reason]), $by);

            return $lesson;
        }

        // The instructor (or the office) withdraws the slot entirely.
        $lesson->forceFill([
            'status' => LessonStatus::Cancelled,
            'cancelled_at' => now(),
            'cancelled_by' => $by->id,
            'cancellation_reason' => $reason,
        ])->save();

        // Tell everyone involved except the person who cancelled.
        collect([$student, $instructor])
            ->filter(fn (?User $u) => $u && ! $u->is($by))
            ->each(fn (User $u) => $u->notify(new LessonCancelled($lesson, $by, $reason)));
        Activity::log('lesson.cancelled', "{$by->name} cancelled ".Activity::lessonLabel($lesson), $lesson, array_filter(['reason' => $reason]), $by);

        return $lesson;
    }

    public function complete(Lesson $lesson, string $feedback, ?int $rating): Lesson
    {
        $lesson->forceFill([
            'status' => LessonStatus::Completed,
            'instructor_feedback' => $feedback,
            'rating' => $rating,
            'completed_at' => now(),
        ])->save();

        $lesson->student?->notify(new LessonCompleted($lesson, $lesson->instructor));
        Activity::log('lesson.completed', "{$lesson->instructor->name} completed ".Activity::lessonLabel($lesson)." with {$lesson->student?->name}", $lesson, array_filter(['rating' => $rating]));

        return $lesson;
    }

    /* ----------------------------------------------------------------- */

    private function releaseSlot(Lesson $lesson): Lesson
    {
        $lesson->forceFill([
            'student_id' => null,
            'status' => LessonStatus::Available,
            'student_notes' => null,
            'booked_at' => null,
            'confirmed_at' => null,
            'reminder_sent_at' => null,
            'paid_at' => null,
            'payment_method' => null,
            'payment_reference' => null,
            'payment_recorded_by' => null,
        ])->save();

        return $lesson;
    }

    private function ensureInstructorIsFree(User $instructor, CarbonInterface $start, CarbonInterface $end, ?int $ignoreId = null): void
    {
        if ($start->isPast()) {
            throw new SchedulingException('A lesson cannot be scheduled in the past.');
        }

        $clash = $instructor->teachingLessons()
            ->where('status', '!=', LessonStatus::Cancelled)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->overlapping($start, $end)
            ->first();

        if ($clash) {
            throw new SchedulingException(sprintf(
                'This time overlaps with your existing lesson on %s (%s - %s).',
                $clash->starts_at->format('D d M Y'),
                $clash->starts_at->format('H:i'),
                $clash->ends_at->format('H:i'),
            ));
        }
    }
}

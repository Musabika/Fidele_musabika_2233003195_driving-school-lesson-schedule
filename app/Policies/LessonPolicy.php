<?php

namespace App\Policies;

use App\Enums\LessonStatus;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class LessonPolicy
{
    public function view(User $user, Lesson $lesson): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isInstructor()) {
            return $lesson->instructor_id === $user->id;
        }

        return $lesson->student_id === $user->id || $lesson->isBookable();
    }

    public function create(User $user): bool
    {
        return $user->isInstructor();
    }

    public function update(User $user, Lesson $lesson): Response
    {
        if (! $this->owns($user, $lesson)) {
            return Response::denyAsNotFound();
        }

        return $lesson->status === LessonStatus::Available && ! $lesson->hasStarted()
            ? Response::allow()
            : Response::deny('Only future slots that nobody has booked can be edited.');
    }

    public function delete(User $user, Lesson $lesson): Response
    {
        return $this->update($user, $lesson);
    }

    public function book(User $user, Lesson $lesson): Response
    {
        if (! $user->isStudent()) {
            return Response::deny('Only students can book lessons.');
        }

        return $lesson->isBookable()
            ? Response::allow()
            : Response::deny('Sorry, this slot is no longer available.');
    }

    public function confirm(User $user, Lesson $lesson): Response
    {
        if (! $this->owns($user, $lesson)) {
            return Response::denyAsNotFound();
        }

        return $lesson->status === LessonStatus::Pending && ! $lesson->hasStarted()
            ? Response::allow()
            : Response::deny('Only pending booking requests can be confirmed or rejected.');
    }

    public function reject(User $user, Lesson $lesson): Response
    {
        return $this->confirm($user, $lesson);
    }

    public function complete(User $user, Lesson $lesson): Response
    {
        if (! $this->owns($user, $lesson)) {
            return Response::denyAsNotFound();
        }

        if ($lesson->status !== LessonStatus::Confirmed) {
            return Response::deny('Only confirmed lessons can be marked as completed.');
        }

        return $lesson->hasStarted()
            ? Response::allow()
            : Response::deny('A lesson can only be completed once it has started.');
    }

    public function cancel(User $user, Lesson $lesson): Response
    {
        // The school office can cancel any lesson that has not started yet.
        if ($user->isAdmin()) {
            return in_array($lesson->status, [LessonStatus::Available, ...LessonStatus::active()], true) && ! $lesson->hasStarted()
                ? Response::allow()
                : Response::deny('This lesson can no longer be cancelled.');
        }

        if ($user->isInstructor()) {
            if (! $this->owns($user, $lesson)) {
                return Response::denyAsNotFound();
            }

            return in_array($lesson->status, [LessonStatus::Available, ...LessonStatus::active()], true) && ! $lesson->hasStarted()
                ? Response::allow()
                : Response::deny('This lesson can no longer be cancelled.');
        }

        if ($lesson->student_id !== $user->id) {
            return Response::denyAsNotFound();
        }

        if (! in_array($lesson->status, LessonStatus::active(), true)) {
            return Response::deny('This lesson can no longer be cancelled.');
        }

        if ($lesson->isPaid()) {
            return Response::deny('This lesson is already paid, so it can no longer be cancelled online. Please contact the driving school office.');
        }

        return $lesson->studentCanStillCancel()
            ? Response::allow()
            : Response::deny('Lessons can only be cancelled at least '.Lesson::STUDENT_CANCELLATION_HOURS.' hours in advance. Please contact your instructor.');
    }

    /** A student may move a booking under the same rules as cancelling it (≥ 24 h before). */
    public function reschedule(User $user, Lesson $lesson): Response
    {
        if (! $user->isStudent()) {
            return Response::deny('Only the student who booked a lesson can reschedule it.');
        }

        if ($lesson->student_id !== $user->id) {
            return Response::denyAsNotFound();
        }

        if (! in_array($lesson->status, LessonStatus::active(), true)) {
            return Response::deny('This lesson can no longer be rescheduled.');
        }

        // Unlike cancelling, a paid lesson may be moved: the payment moves with it.
        return $lesson->studentCanStillCancel()
            ? Response::allow()
            : Response::deny('Lessons can only be rescheduled at least '.Lesson::STUDENT_CANCELLATION_HOURS.' hours in advance. Please contact your instructor.');
    }

    /** The lesson's instructor or the office records (or undoes) a payment for a booked lesson. */
    public function recordPayment(User $user, Lesson $lesson): Response
    {
        if (! $user->isAdmin() && ! $this->owns($user, $lesson)) {
            return Response::denyAsNotFound();
        }

        return $lesson->student_id && in_array($lesson->status, [LessonStatus::Pending, LessonStatus::Confirmed, LessonStatus::Completed], true)
            ? Response::allow()
            : Response::deny('Payments can only be recorded for lessons a student has booked.');
    }

    /** A student can see the receipt of their own paid lesson. */
    public function viewReceipt(User $user, Lesson $lesson): Response
    {
        if ($lesson->student_id !== $user->id && ! $user->isAdmin() && ! $this->owns($user, $lesson)) {
            return Response::denyAsNotFound();
        }

        return $lesson->isPaid() ? Response::allow() : Response::deny('This lesson has not been paid yet.');
    }

    /** Only the student who took a completed lesson may review its instructor. */
    public function review(User $user, Lesson $lesson): Response
    {
        if (! $user->isStudent() || $lesson->student_id !== $user->id) {
            return Response::denyAsNotFound();
        }

        return $lesson->status === LessonStatus::Completed
            ? Response::allow()
            : Response::deny('You can review your instructor once the lesson is completed.');
    }

    private function owns(User $user, Lesson $lesson): bool
    {
        return $user->isInstructor() && $lesson->instructor_id === $user->id;
    }
}

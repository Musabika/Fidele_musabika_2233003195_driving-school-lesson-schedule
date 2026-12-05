<?php

namespace App\Http\Controllers\Student;

use App\Enums\LessonStatus;
use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Services\LessonService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RescheduleController extends Controller
{
    /** Pick another open slot of the same instructor. */
    public function create(Request $request, Lesson $lesson): View
    {
        Gate::authorize('reschedule', $lesson);

        $student = $request->user();
        $busy = $student->bookedLessons()
            ->status(LessonStatus::active())
            ->whereKeyNot($lesson->id)
            ->where('starts_at', '>', now())
            ->get(['starts_at', 'ends_at']);

        // Open slots of this instructor that don't clash with the student's other bookings.
        $options = Lesson::bookable()
            ->where('instructor_id', $lesson->instructor_id)
            ->whereKeyNot($lesson->id)
            ->with('instructor')
            ->orderBy('starts_at')
            ->limit(60)
            ->get()
            ->reject(fn (Lesson $slot) => $busy->contains(
                fn ($b) => $b->starts_at < $slot->ends_at && $b->ends_at > $slot->starts_at
            ))
            ->groupBy(fn (Lesson $slot) => $slot->starts_at->toDateString());

        return view('student.lessons.reschedule', [
            'lesson' => $lesson->load('instructor'),
            'optionsByDay' => $options,
        ]);
    }

    public function store(Request $request, Lesson $lesson, Lesson $slot, LessonService $lessons): RedirectResponse
    {
        Gate::authorize('reschedule', $lesson);

        $moved = $lessons->reschedule($lesson, $slot, $request->user());

        return redirect()->route('student.lessons.show', $moved)
            ->with('success', 'Lesson moved to '.$moved->starts_at->format('l d M, H:i').'. Your instructor will confirm the new time.');
    }
}

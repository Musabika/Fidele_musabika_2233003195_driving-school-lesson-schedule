<?php

namespace App\Http\Controllers\Student;

use App\Enums\LessonStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lesson\CancelLessonRequest;
use App\Models\Lesson;
use App\Services\LessonService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LessonController extends Controller
{
    public function __construct(private readonly LessonService $lessons) {}

    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'upcoming');
        $query = $request->user()->bookedLessons()->with('instructor');

        $lessons = match ($tab) {
            'history' => $query->where(fn ($q) => $q->where('starts_at', '<=', now())->orWhereIn('status', [LessonStatus::Completed, LessonStatus::Cancelled]))
                ->orderByDesc('starts_at'),
            default => $query->status(LessonStatus::active())->upcoming(),
        };

        return view('student.lessons.index', [
            'lessons' => $lessons->paginate(10)->withQueryString(),
            'tab' => $tab,
        ]);
    }

    public function show(Lesson $lesson): View
    {
        Gate::authorize('view', $lesson);

        return view('student.lessons.show', ['lesson' => $lesson->load('instructor', 'canceller', 'review')]);
    }

    public function cancel(CancelLessonRequest $request, Lesson $lesson): RedirectResponse
    {
        $this->lessons->cancel($lesson, $request->user(), $request->validated('reason'));

        return redirect()->route('student.lessons.index')->with('success', 'Your booking has been cancelled.');
    }
}

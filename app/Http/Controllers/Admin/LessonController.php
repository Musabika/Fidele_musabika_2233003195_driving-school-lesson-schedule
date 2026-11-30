<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LessonStatus;
use App\Enums\LessonType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lesson\CancelLessonRequest;
use App\Models\Lesson;
use App\Models\User;
use App\Services\LessonService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LessonController extends Controller
{
    public function __construct(private readonly LessonService $lessons) {}

    /** Every lesson in the school, with filters. */
    public function index(Request $request): View
    {
        $filters = $request->only(['status', 'type', 'instructor_id', 'student_id', 'from', 'to']);

        $lessons = Lesson::query()
            ->with(['instructor', 'student'])
            ->filter($filters)
            ->when($filters['student_id'] ?? null, fn ($q, $id) => $q->where('student_id', $id))
            ->when($request->query('search'), fn ($q, $s) => $q->where(fn ($q) => $q
                ->where('location', 'like', "%{$s}%")
                ->orWhereHas('student', fn ($q) => $q->where('name', 'like', "%{$s}%"))
                ->orWhereHas('instructor', fn ($q) => $q->where('name', 'like', "%{$s}%"))))
            ->orderBy('starts_at', $request->query('sort') === 'oldest' ? 'asc' : 'desc')
            ->paginate(20)
            ->withQueryString();

        return view('admin.lessons.index', [
            'lessons' => $lessons,
            'filters' => $filters + $request->only(['search', 'sort']),
            'statuses' => LessonStatus::options(),
            'types' => LessonType::options(),
            'instructors' => User::instructors()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function show(Lesson $lesson): View
    {
        return view('admin.lessons.show', ['lesson' => $lesson->load('instructor', 'student', 'canceller')]);
    }

    public function cancel(CancelLessonRequest $request, Lesson $lesson): RedirectResponse
    {
        $this->lessons->cancel($lesson, $request->user(), $request->validated('reason'));

        return back()->with('success', 'Lesson cancelled. The instructor and student will see your reason.');
    }
}

<?php

namespace App\Http\Controllers\Student;

use App\Enums\LessonType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lesson\BookLessonRequest;
use App\Models\Lesson;
use App\Models\User;
use App\Services\LessonService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(private readonly LessonService $lessons) {}

    /** Browse open slots published by all instructors. */
    public function index(Request $request): View
    {
        $filters = $request->only(['type', 'instructor_id', 'date']);

        return view('student.available', [
            'lessons' => Lesson::bookable()
                ->withInstructorRating()
                ->filter($filters)
                ->orderBy('starts_at')
                ->paginate(12)
                ->withQueryString(),
            'filters' => $filters,
            'types' => LessonType::options(),
            'instructors' => User::instructors()->active()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function store(BookLessonRequest $request, Lesson $lesson): RedirectResponse
    {
        $this->lessons->book($lesson, $request->user(), $request->validated('notes'));

        return redirect()->route('student.lessons.index')
            ->with('success', 'Booking request sent! Your instructor will confirm it shortly.');
    }
}

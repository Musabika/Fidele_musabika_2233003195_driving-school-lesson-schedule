<?php

namespace App\Http\Controllers\Instructor;

use App\Enums\LessonStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentController extends Controller
{
    /** Students who have booked at least one lesson with this instructor. */
    public function index(Request $request): View
    {
        $instructorId = $request->user()->id;

        $students = User::students()
            ->whereHas('bookedLessons', fn ($q) => $q->where('instructor_id', $instructorId))
            ->withCount([
                'bookedLessons as completed_count' => fn ($q) => $q->where('instructor_id', $instructorId)->where('status', LessonStatus::Completed),
                'bookedLessons as upcoming_count' => fn ($q) => $q->where('instructor_id', $instructorId)->whereIn('status', LessonStatus::active())->where('starts_at', '>', now()),
            ])
            ->withAvg(['bookedLessons as average_rating' => fn ($q) => $q->where('instructor_id', $instructorId)->whereNotNull('rating')], 'rating')
            ->when($request->query('search'), fn ($q, $s) => $q->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('instructor.students.index', ['students' => $students]);
    }

    public function show(Request $request, User $student): View
    {
        $instructorId = $request->user()->id;

        $lessons = $student->bookedLessons()->where('instructor_id', $instructorId)->orderByDesc('starts_at')->get();

        abort_if(! $student->isStudent() || $lessons->isEmpty(), 404);

        return view('instructor.students.show', [
            'student' => $student,
            'lessons' => $lessons,
            'progress' => $student->progressSummary(),
        ]);
    }
}

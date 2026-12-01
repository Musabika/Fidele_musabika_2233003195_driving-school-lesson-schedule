<?php

namespace App\Http\Controllers\Student;

use App\Enums\LessonStatus;
use App\Http\Controllers\Controller;
use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $student = $request->user();

        return view('student.dashboard', [
            'progress' => $student->progressSummary(),
            'upcoming' => $student->bookedLessons()->status(LessonStatus::active())->upcoming()->with('instructor')->take(5)->get(),
            'recentFeedback' => $student->bookedLessons()->status(LessonStatus::Completed)
                ->whereNotNull('instructor_feedback')->with('instructor')->orderByDesc('starts_at')->take(3)->get(),
            'nextAvailable' => Lesson::bookable()->withInstructorRating()->orderBy('starts_at')->take(3)->get(),
            // Most recent completed lesson the student has not reviewed yet.
            'toReview' => $student->bookedLessons()->status(LessonStatus::Completed)
                ->whereDoesntHave('review')->with('instructor')->orderByDesc('starts_at')->first(),
        ]);
    }
}

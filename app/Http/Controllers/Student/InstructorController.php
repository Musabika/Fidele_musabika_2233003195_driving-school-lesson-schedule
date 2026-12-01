<?php

namespace App\Http\Controllers\Student;

use App\Enums\LessonStatus;
use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\User;
use App\Services\ReviewService;
use Illuminate\View\View;

class InstructorController extends Controller
{
    /** Instructor profile as students see it: bio, reviews and open slots. */
    public function show(User $instructor, ReviewService $reviews): View
    {
        abort_unless($instructor->isInstructor() && $instructor->is_active, 404);

        return view('student.instructor', [
            'instructor' => $instructor,
            'summary' => $reviews->summaryFor($instructor),
            'reviews' => $instructor->receivedReviews()->with(['student', 'lesson'])->latest()->paginate(6),
            'completedLessons' => $instructor->teachingLessons()->status(LessonStatus::Completed)->count(),
            'openSlots' => Lesson::bookable()->where('instructor_id', $instructor->id)->withInstructorRating()->orderBy('starts_at')->take(6)->get(),
        ]);
    }
}

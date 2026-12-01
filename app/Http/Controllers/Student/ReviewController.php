<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Lesson\ReviewLessonRequest;
use App\Models\Lesson;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;

class ReviewController extends Controller
{
    /** Create or update the student's review for a completed lesson. */
    public function store(ReviewLessonRequest $request, Lesson $lesson, ReviewService $reviews): RedirectResponse
    {
        $isUpdate = $lesson->review()->exists();

        $reviews->save($lesson, (int) $request->validated('rating'), $request->validated('comment'));

        return back()->with('success', $isUpdate ? 'Your review was updated.' : 'Thanks! Your review helps other students choose an instructor.');
    }
}

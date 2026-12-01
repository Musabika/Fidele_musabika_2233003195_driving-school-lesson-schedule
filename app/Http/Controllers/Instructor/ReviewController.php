<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Services\ReviewService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    /** What students say about the logged-in instructor. */
    public function index(Request $request, ReviewService $reviews): View
    {
        $instructor = $request->user();

        return view('instructor.reviews', [
            'summary' => $reviews->summaryFor($instructor),
            'reviews' => $instructor->receivedReviews()->with(['student', 'lesson'])->latest()->paginate(10),
        ]);
    }
}

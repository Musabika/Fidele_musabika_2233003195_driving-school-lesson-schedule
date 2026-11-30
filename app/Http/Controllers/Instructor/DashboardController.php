<?php

namespace App\Http\Controllers\Instructor;

use App\Enums\LessonStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $instructor = $request->user();
        $lessons = $instructor->teachingLessons();

        return view('instructor.dashboard', [
            'stats' => [
                'pending' => (clone $lessons)->status(LessonStatus::Pending)->upcoming()->count(),
                'today' => (clone $lessons)->status(LessonStatus::Confirmed)->whereDate('starts_at', today())->count(),
                'open' => (clone $lessons)->bookable()->count(),
                'completed_month' => (clone $lessons)->status(LessonStatus::Completed)
                    ->whereBetween('starts_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
            ],
            'pendingRequests' => (clone $lessons)->status(LessonStatus::Pending)->upcoming()->with('student')->take(5)->get(),
            'todayLessons' => (clone $lessons)->status([LessonStatus::Confirmed, LessonStatus::Completed])
                ->whereDate('starts_at', today())->orderBy('starts_at')->with('student')->get(),
            'toComplete' => (clone $lessons)->status(LessonStatus::Confirmed)->past()->with('student')->take(5)->get(),
            'upcoming' => (clone $lessons)->status(LessonStatus::Confirmed)->upcoming()->with('student')->take(6)->get(),
        ]);
    }
}

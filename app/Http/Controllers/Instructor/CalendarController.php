<?php

namespace App\Http\Controllers\Instructor;

use App\Enums\LessonStatus;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    /** Week view of the instructor's schedule. ?week=YYYY-MM-DD (any day of the week). */
    public function __invoke(Request $request): View
    {
        $request->validate(['week' => ['nullable', 'date']]);

        $start = CarbonImmutable::parse($request->query('week', 'today'))->startOfWeek();
        $end = $start->endOfWeek();

        $lessons = $request->user()->teachingLessons()
            ->with('student')
            ->where('status', '!=', LessonStatus::Cancelled)
            ->whereBetween('starts_at', [$start, $end])
            ->orderBy('starts_at')
            ->get()
            ->groupBy(fn ($lesson) => $lesson->starts_at->toDateString());

        return view('instructor.calendar', [
            'days' => CarbonPeriod::create($start, $start->addDays(6)),
            'lessons' => $lessons,
            'start' => $start,
            'end' => $end,
            'previous' => $start->subWeek()->toDateString(),
            'next' => $start->addWeek()->toDateString(),
            'weekTotal' => $lessons->flatten()->count(),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Instructor;

use App\Enums\LessonType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lesson\BulkLessonRequest;
use App\Http\Requests\Lesson\StoreLessonRequest;
use App\Models\Lesson;
use App\Services\LessonService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BulkLessonController extends Controller
{
    public function create(): View
    {
        Gate::authorize('create', Lesson::class);

        return view('instructor.lessons.bulk', [
            'types' => LessonType::cases(),
            'durations' => StoreLessonRequest::DURATIONS,
            'times' => BulkLessonRequest::startTimes(),
        ]);
    }

    public function store(BulkLessonRequest $request, LessonService $lessons): RedirectResponse
    {
        ['created' => $created, 'skipped' => $skipped] = $lessons->createBulk($request->user(), $request->validated());

        $message = $created->count().' '.str('slot')->plural($created->count()).' published';
        if ($skipped) {
            $message .= ', '.count($skipped).' skipped because they were in the past or overlapped another lesson';
        }

        return redirect()
            ->route('instructor.calendar', ['week' => $created->first()?->starts_at->toDateString()])
            ->with($created->isEmpty() ? 'error' : 'success', $message.'.');
    }
}

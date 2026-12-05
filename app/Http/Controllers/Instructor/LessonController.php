<?php

namespace App\Http\Controllers\Instructor;

use App\Enums\LessonStatus;
use App\Enums\LessonType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lesson\CancelLessonRequest;
use App\Http\Requests\Lesson\CompleteLessonRequest;
use App\Http\Requests\Lesson\StoreLessonRequest;
use App\Http\Requests\Lesson\UpdateLessonRequest;
use App\Models\Lesson;
use App\Services\LessonService;
use App\Support\CsvExport;
use App\Support\LessonCsvColumns;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LessonController extends Controller
{
    public function __construct(private readonly LessonService $lessons) {}

    public function index(Request $request): View
    {
        $lessons = $this->filteredQuery($request)->paginate(15)->withQueryString();

        return view('instructor.lessons.index', [
            'lessons' => $lessons,
            'filters' => $request->only(['status', 'type', 'from', 'to']) + ['when' => $request->query('when', 'upcoming')],
            'statuses' => LessonStatus::options(),
            'types' => LessonType::options(),
        ]);
    }

    /** Download the instructor's lessons matching the current filters as CSV. */
    public function export(Request $request): StreamedResponse
    {
        return CsvExport::download(
            $this->filteredQuery($request)->with(['instructor', 'review']),
            LessonCsvColumns::all(),
            'my-lessons-'.now()->format('Y-m-d').'.csv',
        );
    }

    /** The same filters for the list and the CSV export. */
    private function filteredQuery(Request $request): HasMany
    {
        $when = $request->query('when', 'upcoming');

        return $request->user()->teachingLessons()
            ->with('student')
            ->filter($request->only(['status', 'type', 'from', 'to']))
            ->when($when === 'upcoming', fn ($q) => $q->upcoming())
            ->when($when === 'past', fn ($q) => $q->past())
            ->when(! in_array($when, ['upcoming', 'past'], true), fn ($q) => $q->orderByDesc('starts_at'))
            ->orderBy('id');
    }

    public function create(): View
    {
        Gate::authorize('create', Lesson::class);

        return view('instructor.lessons.form', [
            'lesson' => new Lesson(['starts_at' => now()->addDay()->setTime(9, 0)]),
            'duration' => 60,
            'types' => LessonType::options(),
            'durations' => StoreLessonRequest::DURATIONS,
        ]);
    }

    public function store(StoreLessonRequest $request): RedirectResponse
    {
        $created = $this->lessons->createSlots($request->user(), $request->validated());

        return redirect()->route('instructor.lessons.index')
            ->with('success', $created->count() === 1
                ? 'Lesson slot published. Students can now book it.'
                : "{$created->count()} weekly lesson slots published.");
    }

    public function show(Lesson $lesson): View
    {
        Gate::authorize('view', $lesson);

        $lesson->load('student', 'canceller');

        return view('instructor.lessons.show', ['lesson' => $lesson]);
    }

    public function edit(Lesson $lesson): View
    {
        Gate::authorize('update', $lesson);

        return view('instructor.lessons.form', [
            'lesson' => $lesson,
            'duration' => $lesson->durationInMinutes(),
            'types' => LessonType::options(),
            'durations' => StoreLessonRequest::DURATIONS,
        ]);
    }

    public function update(UpdateLessonRequest $request, Lesson $lesson): RedirectResponse
    {
        $this->lessons->updateSlot($lesson, $request->validated());

        return redirect()->route('instructor.lessons.show', $lesson)->with('success', 'Lesson slot updated.');
    }

    public function destroy(Lesson $lesson): RedirectResponse
    {
        Gate::authorize('delete', $lesson);

        $this->lessons->deleteSlot($lesson);

        return redirect()->route('instructor.lessons.index')->with('success', 'Lesson slot deleted.');
    }

    public function confirm(Lesson $lesson): RedirectResponse
    {
        Gate::authorize('confirm', $lesson);

        $this->lessons->confirm($lesson);

        return back()->with('success', "Lesson with {$lesson->student->name} confirmed.");
    }

    public function reject(Lesson $lesson): RedirectResponse
    {
        Gate::authorize('reject', $lesson);

        $this->lessons->reject($lesson);

        return back()->with('success', 'Booking request rejected. The slot is open again.');
    }

    public function cancel(CancelLessonRequest $request, Lesson $lesson): RedirectResponse
    {
        $this->lessons->cancel($lesson, $request->user(), $request->validated('reason'));

        return back()->with('success', 'Lesson cancelled.');
    }

    public function complete(CompleteLessonRequest $request, Lesson $lesson): RedirectResponse
    {
        $this->lessons->complete($lesson, $request->validated('feedback'), $request->validated('rating'));

        return redirect()->route('instructor.lessons.show', $lesson)->with('success', 'Lesson marked as completed.');
    }
}

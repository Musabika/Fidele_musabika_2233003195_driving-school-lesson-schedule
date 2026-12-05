<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Lesson\BookLessonRequest;
use App\Http\Requests\Lesson\CancelLessonRequest;
use App\Http\Requests\Lesson\CompleteLessonRequest;
use App\Http\Requests\Lesson\ReviewLessonRequest;
use App\Http\Requests\Lesson\StoreLessonRequest;
use App\Http\Requests\Lesson\UpdateLessonRequest;
use App\Http\Resources\LessonResource;
use App\Models\Lesson;
use App\Services\LessonService;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class LessonController extends Controller
{
    public function __construct(private readonly LessonService $lessons) {}

    /**
     * GET /api/v1/lessons
     * Instructor: lessons they teach. Student: lessons they booked.
     * Filters: status, type, date, from, to, when=upcoming|past
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $query = match (true) {
            $user->isAdmin() => Lesson::query()->with(['instructor', 'student']), // the office sees every lesson
            $user->isInstructor() => $user->teachingLessons()->with('student'),
            default => $user->bookedLessons()->with('instructor'),
        };

        $lessons = $query
            ->filter($request->only(['status', 'type', 'date', 'from', 'to']))
            ->when($request->query('when') === 'upcoming', fn ($q) => $q->upcoming())
            ->when($request->query('when') === 'past', fn ($q) => $q->past())
            ->when(! $request->query('when'), fn ($q) => $q->orderBy('starts_at'))
            ->paginate($request->integer('per_page', 20));

        return LessonResource::collection($lessons);
    }

    /** GET /api/v1/lessons/available — open slots (filters: type, instructor_id, date). */
    public function available(Request $request): AnonymousResourceCollection
    {
        $lessons = Lesson::bookable()
            ->with('instructor')
            ->filter($request->only(['type', 'instructor_id', 'date', 'from', 'to']))
            ->orderBy('starts_at')
            ->paginate($request->integer('per_page', 20));

        return LessonResource::collection($lessons);
    }

    public function show(Lesson $lesson): LessonResource
    {
        Gate::authorize('view', $lesson);

        return new LessonResource($lesson->load('instructor', 'student'));
    }

    public function store(StoreLessonRequest $request): JsonResponse
    {
        $created = $this->lessons->createSlots($request->user(), $request->validated());

        return LessonResource::collection($created)->response()->setStatusCode(201);
    }

    public function update(UpdateLessonRequest $request, Lesson $lesson): LessonResource
    {
        return new LessonResource($this->lessons->updateSlot($lesson, $request->validated()));
    }

    public function destroy(Lesson $lesson): JsonResponse
    {
        Gate::authorize('delete', $lesson);

        $this->lessons->deleteSlot($lesson);

        return response()->json(null, 204);
    }

    public function book(BookLessonRequest $request, Lesson $lesson): LessonResource
    {
        return new LessonResource($this->lessons->book($lesson, $request->user(), $request->validated('notes'))->load('instructor'));
    }

    public function confirm(Lesson $lesson): LessonResource
    {
        Gate::authorize('confirm', $lesson);

        return new LessonResource($this->lessons->confirm($lesson)->load('student'));
    }

    public function reject(Lesson $lesson): LessonResource
    {
        Gate::authorize('reject', $lesson);

        return new LessonResource($this->lessons->reject($lesson));
    }

    public function cancel(CancelLessonRequest $request, Lesson $lesson): LessonResource
    {
        return new LessonResource($this->lessons->cancel($lesson, $request->user(), $request->validated('reason')));
    }

    public function complete(CompleteLessonRequest $request, Lesson $lesson): LessonResource
    {
        return new LessonResource(
            $this->lessons->complete($lesson, $request->validated('feedback'), $request->validated('rating'))->load('student')
        );
    }

    /** POST /api/v1/lessons/{lesson}/reschedule {slot_id} — move my booking to another slot of the same instructor. */
    public function reschedule(Request $request, Lesson $lesson): LessonResource
    {
        Gate::authorize('reschedule', $lesson);
        $data = $request->validate(['slot_id' => ['required', 'integer', 'exists:lessons,id']]);

        $moved = $this->lessons->reschedule($lesson, Lesson::findOrFail($data['slot_id']), $request->user());

        return new LessonResource($moved->load('instructor'));
    }

    /** POST /api/v1/lessons/{lesson}/review — student rates the instructor (create or update). */
    public function review(ReviewLessonRequest $request, Lesson $lesson, ReviewService $reviews): LessonResource
    {
        $reviews->save($lesson, (int) $request->validated('rating'), $request->validated('comment'));

        return new LessonResource($lesson->load('instructor', 'review'));
    }
}

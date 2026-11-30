<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\LessonStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\LessonResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AdminStatistics;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DashboardController extends Controller
{
    /** GET /api/v1/dashboard — role-specific summary. */
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            $stats = app(AdminStatistics::class);

            return response()->json([
                'overview' => $stats->overview(),
                'lessons_by_status' => $stats->lessonsByStatus(),
                'slots_next_14_days' => $stats->slotsPerDay(14)->map(fn ($d) => [
                    'date' => $d['date']->toDateString(), 'booked' => $d['booked'], 'open' => $d['open'],
                ]),
            ]);
        }

        if ($user->isStudent()) {
            return response()->json([
                'progress' => $user->progressSummary(),
                'upcoming' => LessonResource::collection(
                    $user->bookedLessons()->status(LessonStatus::active())->upcoming()->with('instructor')->take(5)->get()
                ),
            ]);
        }

        $lessons = $user->teachingLessons();

        return response()->json([
            'stats' => [
                'pending_requests' => (clone $lessons)->status(LessonStatus::Pending)->upcoming()->count(),
                'confirmed_upcoming' => (clone $lessons)->status(LessonStatus::Confirmed)->upcoming()->count(),
                'open_slots' => (clone $lessons)->bookable()->count(),
                'awaiting_completion' => (clone $lessons)->status(LessonStatus::Confirmed)->past()->count(),
            ],
            'pending_requests' => LessonResource::collection(
                (clone $lessons)->status(LessonStatus::Pending)->upcoming()->with('student')->take(10)->get()
            ),
        ]);
    }

    /** GET /api/v1/instructors — list instructors (for filtering available slots). */
    public function instructors(): AnonymousResourceCollection
    {
        return UserResource::collection(User::instructors()->active()->orderBy('name')->get());
    }
}

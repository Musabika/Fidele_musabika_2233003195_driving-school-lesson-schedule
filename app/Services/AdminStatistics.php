<?php

namespace App\Services;

use App\Enums\LessonStatus;
use App\Enums\LessonType;
use App\Enums\UserRole;
use App\Models\Lesson;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * School-wide figures for the administrator dashboard (web + API).
 */
class AdminStatistics
{
    /** @return array<string, int|float|null> */
    public function overview(): array
    {
        $usersByRole = User::query()->select('role', DB::raw('count(*) as total'))->groupBy('role')->pluck('total', 'role');
        $lessonsByStatus = $this->lessonsByStatus();

        $nextTwoWeeks = Lesson::query()
            ->where('status', '!=', LessonStatus::Cancelled)
            ->whereBetween('starts_at', [now(), now()->addDays(14)]);
        $slots = (clone $nextTwoWeeks)->count();
        $booked = (clone $nextTwoWeeks)->whereIn('status', LessonStatus::active())->count();

        return [
            'students' => (int) ($usersByRole[UserRole::Student->value] ?? 0),
            'instructors' => (int) ($usersByRole[UserRole::Instructor->value] ?? 0),
            'admins' => (int) ($usersByRole[UserRole::Admin->value] ?? 0),
            'inactive_users' => User::where('is_active', false)->count(),
            'new_users_month' => User::where('created_at', '>=', now()->startOfMonth())->count(),
            'pending_requests' => Lesson::status(LessonStatus::Pending)->where('starts_at', '>', now())->count(),
            'upcoming_confirmed' => Lesson::status(LessonStatus::Confirmed)->where('starts_at', '>', now())->count(),
            'completed_total' => $lessonsByStatus[LessonStatus::Completed->value],
            'completed_month' => Lesson::status(LessonStatus::Completed)
                ->whereBetween('starts_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
            'revenue_month' => (float) Lesson::status(LessonStatus::Completed)
                ->whereBetween('starts_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('price'),
            'utilisation' => $slots ? (int) round($booked / $slots * 100) : null, // % of next-14-day slots that are booked
            'outstanding_amount' => (float) Lesson::unpaid()->sum('price'),
            'outstanding_count' => Lesson::unpaid()->count(),
            'collected_month' => (float) Lesson::whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('price'),
        ];
    }

    /** @return array<string, int> status => count (every status present) */
    public function lessonsByStatus(): array
    {
        $counts = Lesson::query()->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');

        return collect(LessonStatus::cases())
            ->mapWithKeys(fn (LessonStatus $s) => [$s->value => (int) ($counts[$s->value] ?? 0)])
            ->all();
    }

    /**
     * Booked vs open slots per day for the next $days days.
     *
     * @return Collection<int, array{date: CarbonImmutable, booked: int, open: int}>
     */
    public function slotsPerDay(int $days = 14): Collection
    {
        $start = CarbonImmutable::today();

        $lessons = Lesson::query()
            ->whereIn('status', [LessonStatus::Available, ...LessonStatus::active()])
            ->whereBetween('starts_at', [$start, $start->addDays($days)->endOfDay()])
            ->get(['starts_at', 'status'])
            ->groupBy(fn (Lesson $l) => $l->starts_at->toDateString());

        return collect(range(0, $days - 1))->map(function (int $offset) use ($start, $lessons) {
            $date = $start->addDays($offset);
            $day = $lessons->get($date->toDateString(), collect());

            return [
                'date' => $date,
                'booked' => $day->filter(fn (Lesson $l) => $l->status !== LessonStatus::Available)->count(),
                'open' => $day->where('status', LessonStatus::Available)->count(),
            ];
        });
    }

    /** @return Collection<int, array{type: LessonType, total: int}> sorted by total, completed + upcoming lessons only */
    public function popularLessonTypes(): Collection
    {
        $counts = Lesson::query()
            ->whereIn('status', [LessonStatus::Completed, ...LessonStatus::active()])
            ->select('type', DB::raw('count(*) as total'))
            ->groupBy('type')
            ->pluck('total', 'type');

        return collect(LessonType::cases())
            ->map(fn (LessonType $t) => ['type' => $t, 'total' => (int) ($counts[$t->value] ?? 0)])
            ->sortByDesc('total')
            ->values();
    }

    /** @return Collection<int, User> instructors with workload and rating figures */
    public function instructorLeaderboard(int $limit = 5): Collection
    {
        return User::instructors()
            ->withCount([
                'teachingLessons as completed_count' => fn ($q) => $q->where('status', LessonStatus::Completed),
                'teachingLessons as upcoming_count' => fn ($q) => $q->whereIn('status', LessonStatus::active())->where('starts_at', '>', now()),
                'teachingLessons as open_count' => fn ($q) => $q->bookable(),
            ])
            // Rating = what students say about the instructor (reviews), not the
            // skill score the instructor gives students.
            ->withAvg('receivedReviews as average_rating', 'rating')
            ->withCount('receivedReviews as reviews_count')
            ->orderByDesc('completed_count')
            ->orderByDesc('upcoming_count')
            ->take($limit)
            ->get();
    }

    /** @return Collection<int, Lesson> most recently changed booked/cancelled/completed lessons */
    public function recentActivity(int $limit = 8): Collection
    {
        return Lesson::query()
            ->with(['instructor', 'student', 'canceller'])
            ->where(fn ($q) => $q->whereNotNull('booked_at')->orWhereNotNull('cancelled_at'))
            ->latest('updated_at')
            ->take($limit)
            ->get();
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\LessonStatus;
use App\Models\Lesson;
use App\Models\User;
use App\Support\IcsCalendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * iCalendar (.ics) downloads and the personal subscription feed, so lessons
 * show up in Google Calendar, Outlook or Apple Calendar.
 */
class CalendarExportController extends Controller
{
    /** One lesson as an .ics file ("Add to calendar"). */
    public function lesson(Request $request, Lesson $lesson): Response
    {
        $user = $request->user();
        abort_unless(
            $user->isAdmin() || $lesson->instructor_id === $user->id || $lesson->student_id === $user->id,
            404,
        );

        return $this->ics(IcsCalendar::build([$lesson->load('instructor', 'student')], 'Driving lesson', $user), "lesson-{$lesson->id}.ics");
    }

    /** All of my upcoming lessons as one .ics file. */
    public function mine(Request $request): Response
    {
        $user = $request->user();

        return $this->ics(
            IcsCalendar::build($this->upcomingFor($user), config('app.name').' lessons', $user),
            'my-driving-lessons.ics',
        );
    }

    /**
     * Personal subscription feed — no login, the secret token in the URL is the
     * credential. Calendar apps poll it, so changes show up automatically.
     */
    public function feed(string $token): Response
    {
        $user = User::where('calendar_token', $token)->where('is_active', true)->firstOrFail();

        return $this->ics(IcsCalendar::build($this->upcomingFor($user, includeRecent: true), config('app.name').' lessons', $user), 'lessons.ics', inline: true);
    }

    /** Create (or replace) the secret feed token; the old link stops working. */
    public function resetToken(Request $request): RedirectResponse
    {
        Gate::allowIf(fn (User $u) => ! $u->isAdmin());

        $request->user()->forceFill(['calendar_token' => Str::random(48)])->save();

        return back()->with('success', 'New calendar link created. Any old link no longer works.');
    }

    /** @return Collection<int, Lesson> */
    private function upcomingFor(User $user, bool $includeRecent = false)
    {
        $query = $user->isInstructor() ? $user->teachingLessons() : $user->bookedLessons();

        return $query
            ->with(['instructor', 'student'])
            ->whereIn('status', $user->isInstructor()
                ? [LessonStatus::Available, ...LessonStatus::active()]
                : LessonStatus::active())
            // The feed also keeps the last 30 days so finished lessons don't vanish instantly.
            ->where('starts_at', '>=', $includeRecent ? now()->subDays(30) : now())
            ->orderBy('starts_at')
            ->get();
    }

    private function ics(string $body, string $filename, bool $inline = false): Response
    {
        return response($body, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename="'.$filename.'"',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}

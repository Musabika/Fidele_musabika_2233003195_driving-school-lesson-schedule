<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Writes the audit trail. Logging must never break the action being logged,
 * so failures are reported to the application log and swallowed.
 *
 *   Activity::log('lesson.booked', 'Eric booked Parking on Tue 09:00', $lesson);
 */
class Activity
{
    public static function log(string $action, string $description, ?Model $subject = null, array $properties = [], ?User $actor = null): void
    {
        try {
            $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

            // The savepoint (nested transaction) matters on PostgreSQL: a failed INSERT
            // there aborts the whole surrounding transaction, which would undo the
            // action being logged. Rolling back to the savepoint keeps the action safe.
            DB::transaction(fn () => ActivityLog::create([
                'user_id' => ($actor ?? auth()->user())?->id,
                'action' => $action,
                'description' => mb_substr($description, 0, 255),
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'properties' => $properties ?: null,
                'ip_address' => $request?->ip(),
            ]));
        } catch (Throwable $e) {
            Log::warning('Could not write activity log entry', ['action' => $action, 'error' => $e->getMessage()]);
        }
    }

    /** Short "Type on Tue 03 Dec 09:00" label for a lesson. */
    public static function lessonLabel(Lesson $lesson): string
    {
        return $lesson->type->label().' on '.$lesson->starts_at->format('D d M H:i');
    }
}

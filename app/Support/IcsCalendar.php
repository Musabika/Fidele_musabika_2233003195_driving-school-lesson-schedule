<?php

namespace App\Support;

use App\Enums\LessonStatus;
use App\Models\Lesson;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Minimal RFC 5545 (iCalendar) writer for lessons, so they can be added to
 * Google Calendar, Outlook or Apple Calendar. Times are written in UTC.
 */
class IcsCalendar
{
    /** @param iterable<Lesson> $lessons */
    public static function build(iterable $lessons, string $calendarName, ?User $viewer = null): string
    {
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//'.config('app.name').'//Lesson Schedule//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:'.self::escape($calendarName),
            'X-PUBLISHED-TTL:PT1H',
        ];

        foreach (Collection::wrap($lessons) as $lesson) {
            array_push($lines, ...self::event($lesson, $viewer));
        }

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map([self::class, 'fold'], $lines))."\r\n";
    }

    /** @return list<string> */
    private static function event(Lesson $lesson, ?User $viewer): array
    {
        $with = $viewer?->isInstructor()
            ? ($lesson->student ? 'with '.$lesson->student->name : '(open slot)')
            : 'with '.$lesson->instructor->name;

        $description = collect([
            $lesson->type->label().' '.$with,
            'Status: '.$lesson->status->label(),
            $lesson->vehicle ? 'Vehicle: '.$lesson->vehicle : null,
            'Price: '.number_format($lesson->price).' '.config('driving.currency'),
            $lesson->student_notes ? 'Note: '.$lesson->student_notes : null,
        ])->filter()->implode("\n");

        $status = match ($lesson->status) {
            LessonStatus::Confirmed, LessonStatus::Completed => 'CONFIRMED',
            LessonStatus::Cancelled => 'CANCELLED',
            default => 'TENTATIVE',
        };

        $event = [
            'BEGIN:VEVENT',
            'UID:lesson-'.$lesson->id.'@'.(parse_url(config('app.url'), PHP_URL_HOST) ?: 'driveschedule.local'),
            'DTSTAMP:'.self::utc(now()),
            'DTSTART:'.self::utc($lesson->starts_at),
            'DTEND:'.self::utc($lesson->ends_at),
            'SUMMARY:'.self::escape('Driving lesson: '.$lesson->type->label().' '.$with),
            'LOCATION:'.self::escape($lesson->location),
            'DESCRIPTION:'.self::escape($description),
            'STATUS:'.$status,
            'LAST-MODIFIED:'.self::utc($lesson->updated_at ?? now()),
        ];

        if ($status !== 'CANCELLED') {
            array_push($event,
                'BEGIN:VALARM',
                'ACTION:DISPLAY',
                'DESCRIPTION:'.self::escape('Driving lesson in 1 hour'),
                'TRIGGER:-PT1H',
                'END:VALARM',
            );
        }

        $event[] = 'END:VEVENT';

        return $event;
    }

    private static function utc(\DateTimeInterface $date): string
    {
        return Carbon::instance($date)->utc()->format('Ymd\THis\Z');
    }

    /** Escape TEXT values (RFC 5545 §3.3.11). */
    private static function escape(string $text): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], $text);
    }

    /** Fold lines longer than 75 octets (RFC 5545 §3.1) without splitting UTF-8 characters. */
    private static function fold(string $line): string
    {
        if (strlen($line) <= 75) {
            return $line;
        }

        $out = '';
        $current = '';
        foreach (mb_str_split($line) as $char) {
            if (strlen($current.$char) > ($out === '' ? 75 : 74)) {
                $out .= ($out === '' ? '' : "\r\n ").$current;
                $current = '';
            }
            $current .= $char;
        }

        return $out."\r\n ".$current;
    }
}

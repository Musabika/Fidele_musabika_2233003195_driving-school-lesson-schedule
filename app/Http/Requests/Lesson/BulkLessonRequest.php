<?php

namespace App\Http\Requests\Lesson;

use App\Enums\LessonType;
use App\Models\Lesson;
use Carbon\Carbon;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Publish many slots at once: date range × weekdays × start times. */
class BulkLessonRequest extends FormRequest
{
    public const MAX_DAYS = 56;      // 8 weeks

    public const MAX_SLOTS = 200;

    /** Start times offered on the form (07:00–19:00, hourly and half-hourly). */
    public static function startTimes(): array
    {
        return collect(range(7 * 60, 19 * 60, 30))
            ->map(fn (int $m) => sprintf('%02d:%02d', intdiv($m, 60), $m % 60))
            ->all();
    }

    public function authorize(): Response
    {
        return Gate::forUser($this->user())->inspect('create', Lesson::class);
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(LessonType::class)],
            'from' => ['required', 'date', 'after_or_equal:today'],
            'to' => ['required', 'date', 'after_or_equal:from', 'before_or_equal:'.now()->addYear()->toDateString()],
            'weekdays' => ['required', 'array', 'min:1'],
            'weekdays.*' => ['integer', 'between:1,7'], // ISO: 1 = Monday … 7 = Sunday
            'times' => ['required', 'array', 'min:1'],
            'times.*' => ['string', Rule::in(self::startTimes())],
            'duration_minutes' => ['required', 'integer', Rule::in(StoreLessonRequest::DURATIONS)],
            'location' => ['required', 'string', 'max:255'],
            'vehicle' => ['nullable', 'string', 'max:255'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            if ($validator->errors()->hasAny(['from', 'to', 'weekdays', 'times'])) {
                return;
            }

            $days = Carbon::parse($this->input('from'))->diffInDays(Carbon::parse($this->input('to'))) + 1;
            if ($days > self::MAX_DAYS) {
                $validator->errors()->add('to', 'Choose a period of at most '.(self::MAX_DAYS / 7).' weeks.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'weekdays.required' => 'Pick at least one day of the week.',
            'times.required' => 'Pick at least one start time.',
            'from.after_or_equal' => 'The period cannot start in the past.',
        ];
    }
}

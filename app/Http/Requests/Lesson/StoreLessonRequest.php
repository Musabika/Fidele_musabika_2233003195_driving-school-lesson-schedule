<?php

namespace App\Http\Requests\Lesson;

use App\Enums\LessonType;
use App\Models\Lesson;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreLessonRequest extends FormRequest
{
    public const DURATIONS = [30, 45, 60, 90, 120];

    public function authorize(): Response
    {
        return Gate::forUser($this->user())->inspect('create', Lesson::class);
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(LessonType::class)],
            'starts_at' => ['required', 'date', 'after:now'],
            'duration_minutes' => ['required', 'integer', Rule::in(self::DURATIONS)],
            'location' => ['required', 'string', 'max:255'],
            'vehicle' => ['nullable', 'string', 'max:255'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'repeat_weeks' => ['nullable', 'integer', 'min:0', 'max:12'],
        ];
    }

    public function messages(): array
    {
        return [
            'starts_at.after' => 'The lesson must start in the future.',
            'repeat_weeks.max' => 'You can repeat a slot for at most 12 weeks.',
        ];
    }
}

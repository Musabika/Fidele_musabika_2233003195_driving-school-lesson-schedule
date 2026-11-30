<?php

namespace App\Http\Requests\Lesson;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class CompleteLessonRequest extends FormRequest
{
    public function authorize(): Response
    {
        // Gate::inspect keeps the policy's message (and 404 for foreign lessons).
        return Gate::forUser($this->user())->inspect('complete', $this->route('lesson'));
    }

    public function rules(): array
    {
        return [
            'feedback' => ['required', 'string', 'min:5', 'max:2000'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
        ];
    }
}

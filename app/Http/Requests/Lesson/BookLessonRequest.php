<?php

namespace App\Http\Requests\Lesson;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class BookLessonRequest extends FormRequest
{
    public function authorize(): Response
    {
        // Gate::inspect keeps the policy's message (and 404 for foreign lessons).
        return Gate::forUser($this->user())->inspect('book', $this->route('lesson'));
    }

    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}

<?php

namespace App\Http\Requests\Lesson;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class CancelLessonRequest extends FormRequest
{
    public function authorize(): Response
    {
        // Gate::inspect keeps the policy's message (and 404 for foreign lessons).
        return Gate::forUser($this->user())->inspect('cancel', $this->route('lesson'));
    }

    public function rules(): array
    {
        return [
            // Instructors and the office must tell the student why; students may leave it empty.
            'reason' => [$this->user()->isStudent() ? 'nullable' : 'required', 'string', 'max:255'],
        ];
    }
}

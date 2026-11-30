<?php

namespace App\Http\Requests\Lesson;

use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

class UpdateLessonRequest extends StoreLessonRequest
{
    public function authorize(): Response
    {
        // Gate::inspect keeps the policy's message (and 404 for foreign lessons).
        return Gate::forUser($this->user())->inspect('update', $this->route('lesson'));
    }

    public function rules(): array
    {
        return collect(parent::rules())->except('repeat_weeks')->all();
    }
}

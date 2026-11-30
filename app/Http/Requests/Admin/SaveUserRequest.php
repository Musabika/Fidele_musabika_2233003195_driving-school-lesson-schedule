<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Create or update an account from the admin area. */
class SaveUserRequest extends FormRequest
{
    public function authorize(): Response
    {
        /** @var User|null $user */
        $user = $this->route('user');
        $gate = Gate::forUser($this->user());

        return $user ? $gate->inspect('update', $user) : $gate->inspect('create', User::class);
    }

    public function rules(): array
    {
        /** @var User|null $user */
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users')->ignore($user?->id)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'phone' => ['nullable', 'string', 'max:30'],
            'license_number' => [Rule::requiredIf($this->input('role') === UserRole::Instructor->value), 'nullable', 'string', 'max:50'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
            // Required for new accounts; optional (= keep current) when editing.
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return ['license_number.required' => 'Instructors must have an instructor licence number.'];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }
}

<?php

namespace App\Http\Requests\Auth;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            // Admin is deliberately not allowed here — see UserRole::selfRegistrable().
            'role' => ['required', Rule::in(UserRole::selfRegistrable())],
            'phone' => ['nullable', 'string', 'max:30'],
            'license_number' => [Rule::requiredIf($this->input('role') === UserRole::Instructor->value), 'nullable', 'string', 'max:50'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'license_number.required' => 'Instructors must provide their instructor licence number.',
        ];
    }
}

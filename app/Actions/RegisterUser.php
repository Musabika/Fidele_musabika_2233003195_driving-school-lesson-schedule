<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\Activity;
use Illuminate\Auth\Events\Registered;

class RegisterUser
{
    /** @param array{name:string, email:string, password:string, role:string, phone?:string|null, license_number?:string|null} $data */
    public function handle(array $data): User
    {
        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'phone' => $data['phone'] ?? null,
            'license_number' => $data['license_number'] ?? null,
        ]);
        // Role is guarded from mass assignment and only ever set here.
        $user->role = UserRole::from($data['role']);
        $user->save();

        event(new Registered($user));
        Activity::log('user.registered', "{$user->name} signed up as {$user->role->value}", $user, actor: $user);

        return $user;
    }
}

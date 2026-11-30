<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Creates the first administrator on a fresh installation:
 *   php artisan app:create-admin
 *   php artisan app:create-admin --name="Jane" --email=jane@school.rw   (asks for the password)
 */
class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin {--name= : Full name} {--email= : Email address}';

    protected $description = 'Create an administrator account';

    public function handle(): int
    {
        $data = [
            'name' => $this->option('name') ?: text('Full name', required: true),
            'email' => $this->option('email') ?: text('Email address', required: true),
            'password' => password('Password (min. 8 characters)', required: true),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $user = new User($data);
        $user->role = UserRole::Admin;
        $user->email_verified_at = now();
        $user->save();

        $this->components->info("Administrator {$user->email} created.");

        return self::SUCCESS;
    }
}

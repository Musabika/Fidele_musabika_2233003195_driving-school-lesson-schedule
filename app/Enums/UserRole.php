<?php

namespace App\Enums;

enum UserRole: string
{
    case Student = 'student';
    case Instructor = 'instructor';
    case Admin = 'admin';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function dashboardRoute(): string
    {
        return $this->value.'.dashboard';
    }

    /** Badge colour used by the UI. */
    public function color(): string
    {
        return match ($this) {
            self::Student => 'blue',
            self::Instructor => 'green',
            self::Admin => 'amber',
        };
    }

    /**
     * Roles anyone may choose on the public sign-up form / API.
     * Admin accounts are only created by another admin or the
     * `php artisan app:create-admin` command.
     *
     * @return list<string>
     */
    public static function selfRegistrable(): array
    {
        return [self::Student->value, self::Instructor->value];
    }
}

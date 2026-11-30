<?php

namespace App\Enums;

enum UserRole: string
{
    case Student = 'student';
    case Instructor = 'instructor';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function dashboardRoute(): string
    {
        return $this->value.'.dashboard';
    }
}

<?php

namespace App;

enum UserRole: string
{
    case Student = 'student';
    case Instructor = 'instructor';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Student => 'Student',
            self::Instructor => 'Instructor',
            self::Admin => 'Administrator',
        };
    }

    /**
     * The named route of the panel this role lands on after login.
     */
    public function dashboardRoute(): string
    {
        return $this->value.'.dashboard';
    }
}

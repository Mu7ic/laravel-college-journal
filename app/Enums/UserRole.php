<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasLabel
{
    /** The academic office: manages groups, students, teachers and can correct any mark. */
    case Admin = 'admin';

    /** Keeps the journals of their own subjects. */
    case Teacher = 'teacher';

    /** Sees only their own marks. */
    case Student = 'student';

    public function getLabel(): string
    {
        return match ($this) {
            self::Admin => __('Academic office'),
            self::Teacher => __('Teacher'),
            self::Student => __('Student'),
        };
    }
}

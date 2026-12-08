<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Absence: string implements HasLabel
{
    case Unexcused = 'unexcused';
    case Excused = 'excused';

    public function getLabel(): string
    {
        return match ($this) {
            self::Unexcused => __('Absent'),
            self::Excused => __('Absent for a valid reason'),
        };
    }

    /**
     * The letter a teacher writes in a paper journal.
     */
    public function letter(): string
    {
        return match ($this) {
            self::Unexcused => 'н',
            self::Excused => 'у',
        };
    }
}

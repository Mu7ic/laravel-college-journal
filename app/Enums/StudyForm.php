<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * How a group studies. The form decides how many years the programme takes.
 */
enum StudyForm: string implements HasLabel
{
    case FullTime = 'full_time';
    case PartTime = 'part_time';

    public function getLabel(): string
    {
        return match ($this) {
            self::FullTime => __('Full-time'),
            self::PartTime => __('Part-time'),
        };
    }

    /**
     * The number of years of study, which is also the last year a group can be in.
     */
    public function years(): int
    {
        return max(1, config()->integer('journal.study_years.'.$this->value));
    }
}

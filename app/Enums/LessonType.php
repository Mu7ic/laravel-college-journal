<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum LessonType: string implements HasColor, HasLabel
{
    case Lecture = 'lecture';
    case Practice = 'practice';
    case Lab = 'lab';
    case Test = 'test';
    case Exam = 'exam';

    public function getLabel(): string
    {
        return match ($this) {
            self::Lecture => __('Lecture'),
            self::Practice => __('Practice'),
            self::Lab => __('Lab work'),
            self::Test => __('Test'),
            self::Exam => __('Exam'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Lecture, self::Practice => 'gray',
            self::Lab => 'info',
            self::Test => 'warning',
            self::Exam => 'danger',
        };
    }

    /**
     * The short label for a journal column heading.
     */
    public function abbreviation(): string
    {
        return __($this->value);
    }

    /**
     * How much a mark for this lesson counts in the average: a test counts twice, an exam three times.
     */
    public function weight(): int
    {
        return match ($this) {
            self::Lecture, self::Practice, self::Lab => 1,
            self::Test => 2,
            self::Exam => 3,
        };
    }
}

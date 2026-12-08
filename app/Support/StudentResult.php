<?php

namespace App\Support;

use App\Enums\Absence;
use App\Models\Mark;

/**
 * A student's standing in one subject.
 */
final readonly class StudentResult
{
    public function __construct(
        public ?float $average = null,
        public int $absences = 0,
        public int $unexcused = 0,
    ) {}

    /**
     * @param  iterable<Mark>  $marks  with their lessons loaded
     */
    public static function fromMarks(iterable $marks): self
    {
        $absences = 0;
        $unexcused = 0;

        foreach ($marks as $mark) {
            if ($mark->absence !== null) {
                $absences++;
                $unexcused += $mark->absence === Absence::Unexcused ? 1 : 0;
            }
        }

        return new self(Grading::average($marks), $absences, $unexcused);
    }

    public function final(): ?int
    {
        return Grading::final($this->average);
    }

    public function isFailing(): bool
    {
        return Grading::isFailing($this->average);
    }
}

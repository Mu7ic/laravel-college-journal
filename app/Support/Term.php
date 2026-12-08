<?php

namespace App\Support;

/**
 * One semester of one year of study. Terms are also numbered in a row, 1 for the first semester
 * of the first year, so they fit in an address and sort naturally.
 */
final readonly class Term
{
    public const SEMESTERS = 2;

    public function __construct(public int $course, public int $semester) {}

    public static function fromNumber(int $number): self
    {
        $number = max(1, $number);

        return new self(intdiv($number - 1, self::SEMESTERS) + 1, ($number - 1) % self::SEMESTERS + 1);
    }

    public function number(): int
    {
        return ($this->course - 1) * self::SEMESTERS + $this->semester;
    }

    /**
     * "2 курс, 1 семестр"
     */
    public function label(): string
    {
        return __(':course year, semester :semester', ['course' => $this->course, 'semester' => $this->semester]);
    }
}

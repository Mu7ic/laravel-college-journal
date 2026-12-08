<?php

namespace App\Support;

use App\Enums\Absence;
use InvalidArgumentException;

/**
 * What a journal cell holds: a score, an absence, or an absence that was later made up with a score.
 */
final readonly class MarkValue
{
    public function __construct(public ?int $score = null, public ?Absence $absence = null) {}

    /**
     * Read what a teacher typed: "5", "н" (absent), "у" (absent for a valid reason) or "н4"
     * (was absent, made the lesson up for a 4). An empty string clears the cell.
     *
     * @throws InvalidArgumentException when the text is not a mark.
     */
    public static function parse(string $input): self
    {
        $min = config()->integer('journal.min_score');
        $max = config()->integer('journal.max_score');
        $error = __('Enter a mark from :min to :max, «н» or «у».', ['min' => $min, 'max' => $max]);

        if (preg_match('/^(н|n|у|u|y)?\s*(\d{1,2})?$/u', mb_strtolower(trim($input)), $match) !== 1) {
            throw new InvalidArgumentException($error);
        }

        $score = ($match[2] ?? '') === '' ? null : (int) $match[2];

        if ($score !== null && ($score < $min || $score > $max)) {
            throw new InvalidArgumentException($error);
        }

        return new self($score, match ($match[1] ?? '') {
            'н', 'n' => Absence::Unexcused,
            'у', 'u', 'y' => Absence::Excused,
            default => null,
        });
    }

    public function isEmpty(): bool
    {
        return $this->score === null && $this->absence === null;
    }

    public function label(): string
    {
        return ($this->absence?->letter() ?? '').($this->score ?? '');
    }
}

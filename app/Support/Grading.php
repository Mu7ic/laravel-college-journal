<?php

namespace App\Support;

use App\Models\Mark;

/**
 * How marks turn into an average and a final mark.
 */
final class Grading
{
    /**
     * The weighted average of the scores: a test counts twice and an exam three times.
     *
     * @param  iterable<Mark>  $marks  with their lessons loaded
     */
    public static function average(iterable $marks): ?float
    {
        $sum = 0;
        $weights = 0;

        foreach ($marks as $mark) {
            if ($mark->score === null) {
                continue;
            }

            $weight = $mark->lesson->type->weight();
            $sum += $mark->score * $weight;
            $weights += $weight;
        }

        return $weights === 0 ? null : $sum / $weights;
    }

    /**
     * The final mark is the average rounded the school way: 3.5 becomes 4.
     */
    public static function final(?float $average): ?int
    {
        return $average === null ? null : (int) round($average, 0, PHP_ROUND_HALF_UP);
    }

    public static function format(?float $average): string
    {
        return $average === null ? '—' : number_format($average, 2, ',', '');
    }

    public static function isFailing(?float $average): bool
    {
        $final = self::final($average);

        return $final !== null && $final < config()->integer('journal.pass_score');
    }
}

<?php

namespace App\Support;

use App\Models\Mark;
use Illuminate\Database\Eloquent\Builder;

/**
 * Loads marks once and turns them into per-student results.
 */
final class Results
{
    /**
     * @param  array<int, int>  $journalIds
     * @return array<int, array<int, StudentResult>> journal id => student id => result
     */
    public static function forJournals(array $journalIds, ?int $studentId = null): array
    {
        $marks = Mark::query()
            ->with('lesson:id,journal_id,type')
            ->whereHas('lesson', fn (Builder $lesson): Builder => $lesson->whereIn('journal_id', $journalIds))
            ->when($studentId !== null, fn (Builder $query): Builder => $query->where('student_id', $studentId))
            ->get();

        $results = [];

        foreach ($marks->groupBy(fn (Mark $mark): int => $mark->lesson->journal_id) as $journalId => $journalMarks) {
            foreach ($journalMarks->groupBy('student_id') as $student => $studentMarks) {
                $results[(int) $journalId][(int) $student] = StudentResult::fromMarks($studentMarks);
            }
        }

        return $results;
    }
}

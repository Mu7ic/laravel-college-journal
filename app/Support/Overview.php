<?php

namespace App\Support;

use App\Models\Journal;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * The numbers behind the dashboard, for the journals of the current semester a user can see.
 */
final class Overview
{
    /** A student with at least this many absences without a valid reason needs attention. */
    public const ABSENCES_ALERT = 4;

    /**
     * @param  Collection<int, Journal>  $journals  with group.students, subject and lessons count loaded
     * @param  array<int, array<int, StudentResult>>  $results
     */
    private function __construct(public Collection $journals, public array $results) {}

    public static function for(User $user): self
    {
        $journals = Journal::query()
            ->visibleTo($user)
            ->current()
            ->with(['group.students', 'subject'])
            ->withCount('lessons')
            ->orderBy('group_id')
            ->orderBy('id')
            ->get();

        return new self($journals, Results::forJournals($journals->modelKeys(), $user->isStudent() ? $user->id : null));
    }

    /**
     * The mean of the students' averages across the journals.
     */
    public function average(?int $journalId = null): ?float
    {
        $averages = [];

        foreach ($this->results as $id => $students) {
            if ($journalId !== null && $id !== $journalId) {
                continue;
            }

            foreach ($students as $result) {
                if ($result->average !== null) {
                    $averages[] = $result->average;
                }
            }
        }

        return $averages === [] ? null : array_sum($averages) / count($averages);
    }

    /**
     * The share of lessons students were present at, in percent.
     */
    public function attendance(?int $studentId = null): ?int
    {
        $seats = 0;
        $absences = 0;

        foreach ($this->journals as $journal) {
            $students = $studentId === null ? ($journal->group?->students->count() ?? 0) : 1;
            $seats += (int) $journal->lessons_count * $students;

            foreach ($this->results[$journal->id] ?? [] as $result) {
                $absences += $result->absences;
            }
        }

        return $seats === 0 ? null : (int) round(($seats - $absences) * 100 / $seats);
    }

    /**
     * Students who are failing a subject or skip it too often.
     *
     * @return list<array{key: string, student: string, group: string, subject: string, average: float|null, unexcused: int, failing: bool}>
     */
    public function atRisk(): array
    {
        $rows = [];

        foreach ($this->journals as $journal) {
            foreach ($journal->group->students ?? [] as $student) {
                $result = $this->results[$journal->id][$student->id] ?? null;

                if ($result === null || (! $result->isFailing() && $result->unexcused < self::ABSENCES_ALERT)) {
                    continue;
                }

                $rows[] = [
                    'key' => $journal->id.'-'.$student->id,
                    'student' => $student->name,
                    'group' => $journal->group->name ?? '',
                    'subject' => $journal->subject->name ?? '',
                    'average' => $result->average,
                    'unexcused' => $result->unexcused,
                    'failing' => $result->isFailing(),
                ];
            }
        }

        usort($rows, fn (array $a, array $b): int => [$b['failing'], $b['unexcused']] <=> [$a['failing'], $a['unexcused']]);

        return $rows;
    }

    public function debts(): int
    {
        $debts = 0;

        foreach ($this->results as $students) {
            foreach ($students as $result) {
                $debts += $result->isFailing() ? 1 : 0;
            }
        }

        return $debts;
    }
}

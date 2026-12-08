<?php

namespace App\Support;

use App\Models\Group;
use App\Models\Journal;
use App\Models\Mark;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * The two tables of the journal: one subject lesson by lesson, and a whole group subject by subject.
 * The teacher's journal, the statement and the students' view of their group are all built from them.
 */
final class GradeSheet
{
    /**
     * Every student of the journal's group with their marks keyed by lesson.
     *
     * @return list<array{student: User, cells: array<int, MarkValue>, result: StudentResult}>
     */
    public static function journalRows(Journal $journal): array
    {
        $journal->loadMissing(['lessons', 'group.students']);

        $lessons = $journal->lessons->keyBy('id');
        $marksByStudent = Mark::query()
            ->whereIn('lesson_id', $lessons->keys())
            ->get()
            ->each(fn (Mark $mark) => $mark->setRelation('lesson', $lessons->get($mark->lesson_id)))
            ->groupBy('student_id');
        $rows = [];

        foreach ($journal->group->students ?? [] as $student) {
            /** @var Collection<int, Mark> $marks */
            $marks = $marksByStudent->get($student->id, new Collection);
            $cells = [];

            foreach ($marks as $mark) {
                $cells[$mark->lesson_id] = $mark->value();
            }

            $rows[] = ['student' => $student, 'cells' => $cells, 'result' => StudentResult::fromMarks($marks)];
        }

        return $rows;
    }

    /**
     * Every student of the group against every subject of one semester.
     *
     * @return array{
     *     journals: Collection<int, Journal>,
     *     rows: list<array{student: User, results: array<int, StudentResult>, average: float|null, absences: int, unexcused: int, debts: int}>,
     * }
     */
    public static function groupRows(Group $group, ?Term $term = null): array
    {
        $group->loadMissing('students');

        $term ??= $group->term();
        $journals = Journal::query()
            ->where('group_id', $group->id)
            ->where('course', $term->course)
            ->where('semester', $term->semester)
            ->with(['subject', 'teacher'])
            ->orderBy('id')
            ->get();
        $results = Results::forJournals($journals->modelKeys());
        $rows = [];

        foreach ($group->students as $student) {
            $studentResults = [];

            foreach ($journals as $journal) {
                $studentResults[$journal->id] = $results[$journal->id][$student->id] ?? new StudentResult;
            }

            $finals = array_filter(array_map(fn (StudentResult $result): ?int => $result->final(), $studentResults), fn (?int $final): bool => $final !== null);

            $rows[] = [
                'student' => $student,
                'results' => $studentResults,
                'average' => $finals === [] ? null : array_sum($finals) / count($finals),
                'absences' => array_sum(array_map(fn (StudentResult $result): int => $result->absences, $studentResults)),
                'unexcused' => array_sum(array_map(fn (StudentResult $result): int => $result->unexcused, $studentResults)),
                'debts' => count(array_filter($studentResults, fn (StudentResult $result): bool => $result->isFailing())),
            ];
        }

        return ['journals' => $journals, 'rows' => $rows];
    }
}

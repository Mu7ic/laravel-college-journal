<?php

namespace Tests\Unit;

use App\Enums\Absence;
use App\Enums\LessonType;
use App\Models\Lesson;
use App\Models\Mark;
use App\Support\Grading;
use App\Support\MarkValue;
use App\Support\StudentResult;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GradingTest extends TestCase
{
    public function test_a_test_counts_twice_and_an_exam_three_times(): void
    {
        $marks = [
            $this->mark(5, LessonType::Practice),
            $this->mark(5, LessonType::Lab),
            $this->mark(3, LessonType::Test),
            $this->mark(2, LessonType::Exam),
        ];

        // (5 + 5 + 3×2 + 2×3) / (1 + 1 + 2 + 3)
        $this->assertEqualsWithDelta(22 / 7, Grading::average($marks), 0.0001);
        $this->assertSame(3, Grading::final(Grading::average($marks)));
    }

    public function test_the_final_mark_rounds_a_half_up_and_fails_below_the_pass_score(): void
    {
        $this->assertSame(4, Grading::final(3.5));
        $this->assertSame(3, Grading::final(3.49));
        $this->assertNull(Grading::final(null));

        $this->assertTrue(Grading::isFailing(2.49));
        $this->assertFalse(Grading::isFailing(2.5));
        $this->assertFalse(Grading::isFailing(null));
    }

    public function test_absences_are_counted_and_do_not_lower_the_average(): void
    {
        $result = StudentResult::fromMarks([
            $this->mark(4, LessonType::Practice),
            $this->mark(null, LessonType::Lecture, Absence::Unexcused),
            $this->mark(null, LessonType::Lecture, Absence::Excused),
            $this->mark(5, LessonType::Practice, Absence::Unexcused),
        ]);

        $this->assertSame(4.5, $result->average);
        $this->assertSame(3, $result->absences);
        $this->assertSame(2, $result->unexcused);
    }

    /**
     * @return array<string, array{string, int|null, Absence|null}>
     */
    public static function entries(): array
    {
        return [
            'a score' => ['5', 5, null],
            'an absence' => ['н', null, Absence::Unexcused],
            'an upper-case absence with spaces' => [' Н ', null, Absence::Unexcused],
            'an absence typed in the latin layout' => ['n', null, Absence::Unexcused],
            'a valid reason' => ['у', null, Absence::Excused],
            'a made-up absence' => ['н4', 4, Absence::Unexcused],
            'a made-up absence with a space' => ['у 3', 3, Absence::Excused],
            'a cleared cell' => ['', null, null],
        ];
    }

    #[DataProvider('entries')]
    public function test_a_journal_cell_reads_what_a_teacher_types(string $input, ?int $score, ?Absence $absence): void
    {
        $value = MarkValue::parse($input);

        $this->assertSame($score, $value->score);
        $this->assertSame($absence, $value->absence);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rejectedEntries(): array
    {
        return [
            'above the scale' => ['6'],
            'below the scale' => ['1'],
            'a word' => ['отлично'],
            'two marks' => ['4 5'],
        ];
    }

    #[DataProvider('rejectedEntries')]
    public function test_a_journal_cell_rejects_what_is_not_a_mark(string $input): void
    {
        $this->expectException(InvalidArgumentException::class);

        MarkValue::parse($input);
    }

    private function mark(?int $score, LessonType $type, ?Absence $absence = null): Mark
    {
        return (new Mark(['score' => $score, 'absence' => $absence]))
            ->setRelation('lesson', new Lesson(['type' => $type]));
    }
}

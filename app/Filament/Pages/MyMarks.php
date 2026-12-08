<?php

namespace App\Filament\Pages;

use App\Filament\Support\ResolvesCurrentUser;
use App\Models\Journal;
use App\Models\Lesson;
use App\Models\Mark;
use App\Models\User;
use App\Support\StudentResult;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

/**
 * The student's cabinet: their own marks in every subject and the homework of recent lessons.
 */
class MyMarks extends Page
{
    use ResolvesCurrentUser;

    /** Homework is listed for lessons of this many last days. */
    public const HOMEWORK_DAYS = 14;

    protected string $view = 'filament.pages.my-marks';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isStudent();
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Studies');
    }

    public static function getNavigationLabel(): string
    {
        return __('My marks');
    }

    public function getTitle(): string
    {
        return __('My marks');
    }

    /**
     * @return list<array{journal: Journal, marks: Collection<int, Mark>, result: StudentResult}>
     */
    public function getSubjects(): array
    {
        $student = $this->currentUser();
        $journals = Journal::query()->visibleTo($student)->with(['subject', 'teacher', 'lessons'])->orderBy('id')->get();
        $subjects = [];

        foreach ($journals as $journal) {
            $lessons = $journal->lessons->keyBy('id');
            $marks = Mark::query()
                ->where('student_id', $student->id)
                ->whereIn('lesson_id', $lessons->keys())
                ->get()
                ->each(fn (Mark $mark) => $mark->setRelation('lesson', $lessons->get($mark->lesson_id)))
                ->sortBy(fn (Mark $mark): string => $mark->lesson->held_on->format('Y-m-d'))
                ->values();

            $subjects[] = ['journal' => $journal, 'marks' => $marks, 'result' => StudentResult::fromMarks($marks)];
        }

        return $subjects;
    }

    /**
     * @return Collection<int, Lesson>
     */
    public function getHomework(): Collection
    {
        return Lesson::query()
            ->whereIn('journal_id', Journal::query()->visibleTo($this->currentUser())->select('id'))
            ->whereNotNull('homework')
            ->where('held_on', '>=', today()->subDays(self::HOMEWORK_DAYS))
            ->with('journal.subject')
            ->latest('held_on')
            ->get();
    }
}

<?php

namespace App\Filament\Pages;

use App\Filament\Support\ResolvesCurrentUser;
use App\Models\Group;
use App\Models\Journal;
use App\Models\Lesson;
use App\Models\User;
use App\Support\GradeSheet;
use App\Support\MarkValue;
use App\Support\StudentResult;
use App\Support\Term;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * The student's cabinet: the journal of their group, read-only, the way it hangs on the wall.
 * All subjects of a semester at once, or one subject lesson by lesson, with the student's own
 * row highlighted. Earlier semesters stay available.
 */
class MyMarks extends Page
{
    use ResolvesCurrentUser;

    /** Homework is listed for lessons of this many last days. */
    public const HOMEWORK_DAYS = 14;

    protected string $view = 'filament.pages.my-marks';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 1;

    /** The subject shown lesson by lesson; null shows every subject of the semester. */
    #[Url(as: 'subject')]
    public ?int $journalId = null;

    #[Url]
    public ?string $month = null;

    /** The semester shown, numbered in a row; the current one unless another is picked. */
    #[Url]
    public ?int $term = null;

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
        return __('Group journal');
    }

    public function getTitle(): string
    {
        $group = $this->getGroup();

        return $group === null ? __('Group journal') : __('Journal of group :name', ['name' => $group->name]);
    }

    public function mount(): void
    {
        $this->showJournal($this->getJournal());
    }

    public function updatedJournalId(): void
    {
        $this->month = null;
        $this->showJournal($this->getJournal());
    }

    public function updatedTerm(): void
    {
        $this->journalId = null;
        $this->month = null;
        $this->term = $this->getTerm()?->number();
    }

    public function getGroup(): ?Group
    {
        return $this->currentUser()->group;
    }

    /**
     * The semester from the address when the group has reached it, otherwise the current one.
     */
    public function getTerm(): ?Term
    {
        return $this->getGroup()?->reachedTerm($this->term);
    }

    /**
     * Every student of the group against every subject of the chosen semester.
     *
     * @return array{
     *     journals: Collection<int, Journal>,
     *     rows: list<array{student: User, results: array<int, StudentResult>, average: float|null, absences: int, unexcused: int, debts: int}>,
     * }
     */
    public function getOverview(): array
    {
        $group = $this->getGroup();

        return $group === null ? ['journals' => new Collection, 'rows' => []] : GradeSheet::groupRows($group, $this->getTerm());
    }

    /**
     * The chosen subject, only when it belongs to the student's own group.
     */
    public function getJournal(): ?Journal
    {
        if ($this->journalId === null) {
            return null;
        }

        return Journal::query()
            ->visibleTo($this->currentUser())
            ->with(['group.students', 'subject', 'teacher', 'lessons'])
            ->find($this->journalId);
    }

    /**
     * @return array<string, string> "2026-12" => "Декабрь"
     */
    public function getMonths(?Journal $journal): array
    {
        $months = [];

        foreach ($journal->lessons ?? [] as $lesson) {
            $months[$lesson->held_on->format('Y-m')] ??= mb_ucfirst($lesson->held_on->translatedFormat('F'));
        }

        return $months;
    }

    /**
     * @return array{
     *     lessons: list<Lesson>,
     *     rows: list<array{student: User, cells: array<int, MarkValue>, result: StudentResult}>,
     * }
     */
    public function getGrid(?Journal $journal): array
    {
        if ($journal === null) {
            return ['lessons' => [], 'rows' => []];
        }

        return [
            'lessons' => array_values(array_filter(
                $journal->lessons->all(),
                fn (Lesson $lesson): bool => $lesson->held_on->format('Y-m') === $this->month,
            )),
            'rows' => GradeSheet::journalRows($journal),
        ];
    }

    /**
     * @return Collection<int, Lesson>
     */
    public function getHomework(): Collection
    {
        $term = $this->getTerm() ?? new Term(1, 1);

        return Lesson::query()
            ->whereIn('journal_id', Journal::query()
                ->visibleTo($this->currentUser())
                ->where('course', $term->course)
                ->where('semester', $term->semester)
                ->when($this->journalId !== null, fn (Builder $journal): Builder => $journal->whereKey($this->journalId))
                ->select('id'))
            ->whereNotNull('homework')
            ->where('held_on', '>=', today()->subDays(self::HOMEWORK_DAYS))
            ->with('journal.subject')
            ->latest('held_on')
            ->get();
    }

    /**
     * Opens a subject together with its semester and the latest month, or the whole semester.
     */
    private function showJournal(?Journal $journal): void
    {
        $this->journalId = $journal?->id;
        $this->term = $journal?->term()->number() ?? $this->getTerm()?->number();

        $months = array_keys($this->getMonths($journal));
        $this->month = match (true) {
            $months === [] => null,
            in_array($this->month, $months, true) => $this->month,
            default => (string) end($months),
        };
    }
}

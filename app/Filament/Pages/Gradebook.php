<?php

namespace App\Filament\Pages;

use App\Enums\LessonType;
use App\Filament\Support\ResolvesCurrentUser;
use App\Models\Journal;
use App\Models\Lesson;
use App\Models\Mark;
use App\Models\MarkChange;
use App\Models\User;
use App\Support\MarkValue;
use App\Support\StudentResult;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Component;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * The teacher's journal: students down the side, lessons across the top, a mark in every cell.
 */
class Gradebook extends Page
{
    use ResolvesCurrentUser;

    /** How many corrected marks are listed under the journal. */
    public const CHANGES_SHOWN = 8;

    protected string $view = 'filament.pages.gradebook';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'journal';

    #[Url(as: 'journal')]
    public ?int $journalId = null;

    #[Url]
    public ?string $month = null;

    /** Bumped after a rejected entry so the cell is redrawn with its stored value. */
    public int $version = 0;

    private ?Journal $journal = null;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ! $user->isStudent();
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Studies');
    }

    public static function getNavigationLabel(): string
    {
        return __('Journal');
    }

    public function getTitle(): string
    {
        return $this->getJournal()?->title() ?? __('Journal');
    }

    public function mount(): void
    {
        $journal = $this->getJournal() ?? $this->journals()->orderBy('group_id')->orderBy('id')->first();
        $this->journalId = $journal?->id;
        $this->journal = null;
        $this->month = $this->normalizedMonth();
    }

    public function updatedJournalId(): void
    {
        $this->journal = null;
        $this->month = null;
        $this->month = $this->normalizedMonth();
    }

    public function getJournal(): ?Journal
    {
        if ($this->journalId === null) {
            return null;
        }

        return $this->journal ??= $this->journals()
            ->with(['group.students', 'subject', 'teacher', 'lessons'])
            ->find($this->journalId);
    }

    /**
     * @return array<string, array<int, string>> group name => journal id => subject name
     */
    public function getJournalOptions(): array
    {
        $options = [];

        foreach ($this->journals()->with(['group', 'subject'])->get() as $journal) {
            $options[$journal->group->name ?? ''][$journal->id] = $journal->subject->name ?? '';
        }

        ksort($options);

        return $options;
    }

    /**
     * @return array<string, string> "2026-12" => "Декабрь"
     */
    public function getMonths(): array
    {
        $months = [];

        foreach ($this->getJournal()->lessons ?? [] as $lesson) {
            $months[$lesson->held_on->format('Y-m')] ??= mb_ucfirst($lesson->held_on->translatedFormat('F'));
        }

        return $months;
    }

    /**
     * @return array{
     *     lessons: list<array{lesson: Lesson, editable: bool}>,
     *     rows: list<array{student: User, cells: array<int, MarkValue>, result: StudentResult}>,
     * }
     */
    public function getGrid(): array
    {
        $journal = $this->getJournal();

        if ($journal === null) {
            return ['lessons' => [], 'rows' => []];
        }

        $user = $this->currentUser();
        $lessons = [];

        foreach ($journal->lessons as $lesson) {
            $lesson->setRelation('journal', $journal);

            if ($lesson->held_on->format('Y-m') === $this->month) {
                $lessons[] = ['lesson' => $lesson, 'editable' => $user->can('mark', $lesson)];
            }
        }

        $marks = Mark::query()->whereIn('lesson_id', $journal->lessons->modelKeys())->get();
        $lessonsById = $journal->lessons->keyBy('id');
        $marks->each(fn (Mark $mark) => $mark->setRelation('lesson', $lessonsById->get($mark->lesson_id)));
        $marksByStudent = $marks->groupBy('student_id');
        $rows = [];

        foreach ($journal->group->students ?? [] as $student) {
            /** @var Collection<int, Mark> $studentMarks */
            $studentMarks = $marksByStudent->get($student->id, new Collection);
            $cells = [];

            foreach ($studentMarks as $mark) {
                $cells[$mark->lesson_id] = $mark->value();
            }

            $rows[] = ['student' => $student, 'cells' => $cells, 'result' => StudentResult::fromMarks($studentMarks)];
        }

        return ['lessons' => $lessons, 'rows' => $rows];
    }

    /**
     * @return array{taught: int, planned: int}
     */
    public function getHours(): array
    {
        $journal = $this->getJournal();

        return [
            'taught' => ($journal?->lessons->count() ?? 0) * config()->integer('journal.lesson_hours'),
            'planned' => $journal->hours ?? 0,
        ];
    }

    /**
     * Marks that were changed after they had been set.
     *
     * @return Collection<int, MarkChange>
     */
    public function getCorrections(): Collection
    {
        return MarkChange::query()
            ->whereHas('lesson', fn (Builder $lesson): Builder => $lesson->where('journal_id', $this->journalId))
            ->whereNotNull('old_value')
            ->with(['lesson', 'student', 'user'])
            ->latest('created_at')
            ->latest('id')
            ->limit(self::CHANGES_SHOWN)
            ->get();
    }

    /**
     * Called by a journal cell when the teacher leaves it.
     */
    public function saveMark(int $lessonId, int $studentId, string $value): void
    {
        $lesson = $this->findLesson($lessonId);
        abort_unless($this->currentUser()->can('mark', $lesson), 403);
        $students = $this->getJournal()?->group?->students;
        abort_unless($students !== null && $students->contains('id', $studentId), 404);

        try {
            $mark = MarkValue::parse($value);
        } catch (InvalidArgumentException $exception) {
            $this->version++;
            Notification::make()->title($exception->getMessage())->danger()->send();

            return;
        }

        $lesson->record($studentId, $mark, $this->currentUser());
    }

    public function editLessonAction(): Action
    {
        return Action::make('editLesson')
            ->modalHeading(fn (array $arguments): string => $this->lessonFromArguments($arguments)->held_on->translatedFormat('j F').' · '.$this->lessonFromArguments($arguments)->type->getLabel())
            ->modalWidth('lg')
            ->modalSubmitActionLabel(__('Save'))
            ->fillForm(fn (array $arguments): array => $this->lessonFromArguments($arguments)->only(['held_on', 'type', 'topic', 'homework']))
            ->schema($this->lessonFields())
            ->disabledForm(fn (array $arguments): bool => ! $this->currentUser()->can('update', $this->lessonFromArguments($arguments)))
            ->modalSubmitAction(fn (Action $action, array $arguments): Action|bool => $this->currentUser()->can('update', $this->lessonFromArguments($arguments)) ? $action : false)
            ->extraModalFooterActions(fn (Action $action, array $arguments): array => $this->currentUser()->can('delete', $this->lessonFromArguments($arguments)) ? [
                $action->makeModalSubmitAction('deleteLesson', arguments: ['delete' => true])
                    ->label(__('Delete lesson'))
                    ->color('danger')
                    ->requiresConfirmation(),
            ] : [])
            ->action(function (array $data, array $arguments): void {
                $lesson = $this->lessonFromArguments($arguments);

                if (($arguments['delete'] ?? false) === true) {
                    abort_unless($this->currentUser()->can('delete', $lesson), 403);
                    $lesson->delete();
                } else {
                    abort_unless($this->currentUser()->can('update', $lesson), 403);
                    $lesson->update($this->lessonAttributes($data));
                }

                $this->journal = null;
                $this->month = $this->normalizedMonth();
            });
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('addLesson')
                ->label(__('Add lesson'))
                ->icon(Heroicon::OutlinedPlus)
                ->modalWidth('lg')
                ->visible(fn (): bool => $this->getJournal() !== null && $this->currentUser()->can('teach', $this->getJournal()))
                ->fillForm(['held_on' => today()->toDateString(), 'type' => LessonType::Practice->value])
                ->schema($this->lessonFields())
                ->action(function (array $data): void {
                    $journal = $this->getJournal();
                    abort_unless($journal !== null && $this->currentUser()->can('teach', $journal), 403);

                    $lesson = $journal->lessons()->create($this->lessonAttributes($data));

                    $this->journal = null;
                    $this->month = $lesson->held_on->format('Y-m');
                }),
        ];
    }

    /**
     * @return array<Component>
     */
    private function lessonFields(): array
    {
        return [
            DatePicker::make('held_on')
                ->label(__('Date'))
                ->required()
                ->maxDate(today()),
            Select::make('type')
                ->label(__('Lesson type'))
                ->options(LessonType::class)
                ->required(),
            TextInput::make('topic')
                ->label(__('Topic'))
                ->required()
                ->maxLength(255),
            Textarea::make('homework')
                ->label(__('Homework'))
                ->rows(3)
                ->maxLength(2000),
        ];
    }

    /**
     * @param  array<mixed>  $data
     * @return array<string, mixed>
     */
    private function lessonAttributes(array $data): array
    {
        return [
            'held_on' => $data['held_on'] ?? null,
            'type' => $data['type'] ?? null,
            'topic' => $data['topic'] ?? null,
            'homework' => $data['homework'] ?? null,
        ];
    }

    /**
     * @param  array<mixed>  $arguments
     */
    private function lessonFromArguments(array $arguments): Lesson
    {
        return $this->findLesson(is_numeric($arguments['lesson'] ?? null) ? (int) $arguments['lesson'] : 0);
    }

    private function findLesson(int $id): Lesson
    {
        $journal = $this->getJournal();
        $lesson = $journal?->lessons->firstWhere('id', $id);
        abort_if($journal === null || $lesson === null, 404);

        return $lesson->setRelation('journal', $journal);
    }

    /**
     * The month from the address when the journal has lessons in it, otherwise the latest month.
     */
    private function normalizedMonth(): string
    {
        $months = array_keys($this->getMonths());

        return in_array($this->month, $months, true)
            ? (string) $this->month
            : ($months === [] ? CarbonImmutable::today()->format('Y-m') : (string) end($months));
    }

    /**
     * @return Builder<Journal>
     */
    private function journals(): Builder
    {
        return Journal::query()->visibleTo($this->currentUser());
    }
}

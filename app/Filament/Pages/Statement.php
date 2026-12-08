<?php

namespace App\Filament\Pages;

use App\Filament\Support\ResolvesCurrentUser;
use App\Models\Group;
use App\Models\Journal;
use App\Models\User;
use App\Support\GradeSheet;
use App\Support\Grading;
use App\Support\StudentResult;
use App\Support\Term;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Url;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * The group's statement: every student against every subject of one semester, with final marks,
 * absences and debts.
 */
class Statement extends Page
{
    use ResolvesCurrentUser;

    protected string $view = 'filament.pages.statement';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 2;

    #[Url(as: 'group')]
    public ?int $groupId = null;

    /** The semester shown, numbered in a row; the current one unless another is picked. */
    #[Url]
    public ?int $term = null;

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
        return __('Statement');
    }

    public function getTitle(): string
    {
        return __('Group statement');
    }

    public function mount(): void
    {
        $groups = $this->getGroupOptions();
        $this->groupId = isset($groups[$this->groupId ?? 0]) ? $this->groupId : array_key_first($groups);
        $this->term = $this->normalizedTerm();
    }

    public function updatedGroupId(): void
    {
        $this->term = null;
        $this->term = $this->normalizedTerm();
    }

    public function updatedTerm(): void
    {
        $this->term = $this->normalizedTerm();
    }

    /**
     * The academic office sees every group, a teacher the groups they teach or curate.
     *
     * @return array<int, string>
     */
    public function getGroupOptions(): array
    {
        $user = $this->currentUser();

        return Group::query()
            ->when(! $user->isAdmin(), fn (Builder $query): Builder => $query->where(
                fn (Builder $group): Builder => $group
                    ->where('curator_id', $user->getKey())
                    ->orWhereHas('journals', fn (Builder $journal): Builder => $journal->where('teacher_id', $user->getKey()))
            ))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->mapWithKeys(fn (Group $group): array => [$group->id => $group->name])
            ->all();
    }

    /**
     * @return array{
     *     group: Group|null,
     *     term: Term,
     *     journals: Collection<int, Journal>,
     *     rows: list<array{student: User, results: array<int, StudentResult>, average: float|null, absences: int, unexcused: int, debts: int}>,
     * }
     */
    public function getStatement(): array
    {
        $group = $this->getGroup();

        if ($group === null) {
            return ['group' => null, 'term' => new Term(1, 1), 'journals' => new Collection, 'rows' => []];
        }

        $term = $group->reachedTerm($this->term);

        return ['group' => $group, 'term' => $term, ...GradeSheet::groupRows($group, $term)];
    }

    private function getGroup(): ?Group
    {
        return isset($this->getGroupOptions()[$this->groupId ?? 0])
            ? Group::query()->with(['students', 'curator'])->find($this->groupId)
            : null;
    }

    /**
     * The semester from the address when the group has reached it, otherwise the current one.
     */
    private function normalizedTerm(): ?int
    {
        return $this->getGroup()?->reachedTerm($this->term)->number();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label(__('Download CSV'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->visible(fn (): bool => $this->groupId !== null)
                ->action(fn (): StreamedResponse => $this->export()),
        ];
    }

    /**
     * Semicolons and a byte order mark, so the file opens correctly in Excel with a Russian locale.
     */
    private function export(): StreamedResponse
    {
        $statement = $this->getStatement();
        abort_if($statement['group'] === null, 404);

        return response()->streamDownload(function () use ($statement): void {
            $file = fopen('php://output', 'w');

            if ($file === false) {
                return;
            }

            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, [
                __('Student'),
                ...$statement['journals']->map(fn (Journal $journal): string => $journal->subject->name ?? '')->all(),
                __('Average'),
                __('Absences'),
                __('Without a valid reason'),
                __('Debts'),
            ], ';', escape: '');

            foreach ($statement['rows'] as $row) {
                fputcsv($file, [
                    $row['student']->name,
                    ...array_map(fn (StudentResult $result): string => (string) ($result->final() ?? ''), array_values($row['results'])),
                    $row['average'] === null ? '' : Grading::format($row['average']),
                    $row['absences'],
                    $row['unexcused'],
                    $row['debts'],
                ], ';', escape: '');
            }

            fclose($file);
        }, 'statement-'.$statement['group']->id.'-term-'.$statement['term']->number().'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}

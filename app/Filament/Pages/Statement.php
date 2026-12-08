<?php

namespace App\Filament\Pages;

use App\Filament\Support\ResolvesCurrentUser;
use App\Models\Group;
use App\Models\Journal;
use App\Models\User;
use App\Support\Grading;
use App\Support\Results;
use App\Support\StudentResult;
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
 * The group's statement: every student against every subject, with final marks, absences and debts.
 */
class Statement extends Page
{
    use ResolvesCurrentUser;

    protected string $view = 'filament.pages.statement';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 2;

    #[Url(as: 'group')]
    public ?int $groupId = null;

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
     *     journals: Collection<int, Journal>,
     *     rows: list<array{student: User, results: array<int, StudentResult>, average: float|null, absences: int, unexcused: int, debts: int}>,
     * }
     */
    public function getStatement(): array
    {
        $group = isset($this->getGroupOptions()[$this->groupId ?? 0])
            ? Group::query()->with(['students', 'curator'])->find($this->groupId)
            : null;

        if ($group === null) {
            return ['group' => null, 'journals' => new Collection, 'rows' => []];
        }

        $journals = Journal::query()->where('group_id', $group->id)->with('subject')->orderBy('id')->get();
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

        return ['group' => $group, 'journals' => $journals, 'rows' => $rows];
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
        }, 'statement-'.$statement['group']->id.'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}

<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\Gradebook;
use App\Models\Lesson;
use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * A teacher's recent lessons that still have no marks, with a link straight to the journal.
 */
class LessonsToMark extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isTeacher();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Lessons to mark'))
            ->query(fn (): Builder => Lesson::query()
                ->whereHas('journal', fn (Builder $journal): Builder => $journal->where('teacher_id', auth()->id()))
                ->where('held_on', '>=', today()->subDays(config()->integer('journal.edit_days')))
                ->doesntHave('marks')
                ->with(['journal.group', 'journal.subject']))
            ->defaultSort('held_on', 'desc')
            ->paginated(false)
            ->emptyStateHeading(__('All recent lessons have marks'))
            ->recordUrl(fn (Lesson $record): string => Gradebook::getUrl(['journal' => $record->journal_id, 'month' => $record->held_on->format('Y-m')]))
            ->columns([
                TextColumn::make('held_on')->label(__('Date'))->date('d.m.Y'),
                TextColumn::make('journal.group.name')->label(__('Group'))->badge()->color('gray'),
                TextColumn::make('journal.subject.name')->label(__('Subject')),
                TextColumn::make('type')->label(__('Lesson type'))->badge(),
                TextColumn::make('topic')->label(__('Topic'))->wrap(),
            ]);
    }
}

<?php

namespace App\Filament\Widgets;

use App\Models\Mark;
use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * The latest marks a student has received.
 */
class MyRecentMarks extends TableWidget
{
    public const SHOWN = 10;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isStudent();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Recent marks'))
            ->query(fn (): Builder => Mark::query()
                ->where('student_id', auth()->id())
                ->with(['lesson.journal.subject'])
                ->latest('updated_at')
                ->latest('id')
                ->limit(self::SHOWN))
            ->paginated(false)
            ->emptyStateHeading(__('No marks yet.'))
            ->columns([
                TextColumn::make('lesson.held_on')->label(__('Date'))->date('d.m.Y'),
                TextColumn::make('lesson.journal.subject.name')->label(__('Subject'))->weight('medium'),
                TextColumn::make('lesson.type')->label(__('Lesson type'))->badge(),
                TextColumn::make('lesson.topic')->label(__('Topic'))->wrap(),
                TextColumn::make('score')
                    ->label(__('Mark'))
                    ->state(fn (Mark $record): string => $record->value()->label())
                    ->weight('bold')
                    ->color(fn (Mark $record): ?string => match (true) {
                        $record->score !== null && $record->score < config()->integer('journal.pass_score') => 'danger',
                        $record->score === null => 'warning',
                        default => null,
                    }),
            ]);
    }
}

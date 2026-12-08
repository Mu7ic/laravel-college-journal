<?php

namespace App\Filament\Widgets;

use App\Filament\Support\ResolvesCurrentUser;
use App\Models\User;
use App\Support\Grading;
use App\Support\Overview;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Students who are failing a subject or keep missing it, for the academic office and the teacher.
 */
class StudentsAtRisk extends TableWidget
{
    use ResolvesCurrentUser;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ! $user->isStudent();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Students who need attention'))
            ->description(__('A failing final mark or :count and more absences without a valid reason', ['count' => Overview::ABSENCES_ALERT]))
            ->records(fn (): array => collect(Overview::for($this->currentUser())->atRisk())->keyBy('key')->all())
            ->paginated(false)
            ->emptyStateHeading(__('Everyone is doing well'))
            ->columns([
                TextColumn::make('student')->label(__('Student'))->weight('medium'),
                TextColumn::make('group')->label(__('Group'))->badge()->color('gray'),
                TextColumn::make('subject')->label(__('Subject')),
                TextColumn::make('average')
                    ->label(__('Average'))
                    ->formatStateUsing(fn (mixed $state): string => Grading::format(is_numeric($state) ? (float) $state : null))
                    ->color(fn (mixed $state): ?string => Grading::isFailing(is_numeric($state) ? (float) $state : null) ? 'danger' : null),
                TextColumn::make('unexcused')
                    ->label(__('Without a valid reason'))
                    ->color(fn (mixed $state): ?string => is_numeric($state) && $state >= Overview::ABSENCES_ALERT ? 'warning' : null),
            ]);
    }
}

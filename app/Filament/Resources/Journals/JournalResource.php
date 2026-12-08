<?php

namespace App\Filament\Resources\Journals;

use App\Enums\StudyForm;
use App\Enums\UserRole;
use App\Filament\Pages\Gradebook;
use App\Filament\Resources\Groups\GroupResource;
use App\Filament\Resources\Journals\Pages\ManageJournals;
use App\Models\Group;
use App\Models\Journal;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

/**
 * Who teaches which subject to which group in which semester. Every row is a journal a
 * teacher can open.
 */
class JournalResource extends Resource
{
    protected static ?string $model = Journal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('College');
    }

    public static function getModelLabel(): string
    {
        return __('journal');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Teaching load');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('group_id')
                ->label(__('Group'))
                ->relationship('group', 'name', fn (Builder $query): Builder => $query->orderBy('name'))
                ->live()
                ->afterStateUpdated(function (Set $set, mixed $state): void {
                    $term = self::group($state)?->term();
                    $set('course', $term->course ?? 1);
                    $set('semester', $term->semester ?? 1);
                })
                ->required(),
            TextInput::make('course')
                ->label(__('Year of study'))
                ->helperText(__('The year and the semester the subject is taught in. Journals of earlier semesters stay in the statement.'))
                ->integer()
                ->minValue(1)
                ->maxValue(fn (Get $get): int => self::group($get('group_id'))?->study_form->years() ?? StudyForm::PartTime->years())
                ->default(1)
                ->required(),
            Select::make('semester')
                ->label(__('Semester'))
                ->options(GroupResource::semesters())
                ->default(1)
                ->selectablePlaceholder(false)
                ->required(),
            Select::make('subject_id')
                ->label(__('Subject'))
                ->relationship('subject', 'name', fn (Builder $query): Builder => $query->orderBy('name'))
                ->searchable()
                ->preload()
                ->required()
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule
                    ->where('group_id', is_numeric($get('group_id')) ? (int) $get('group_id') : null)
                    ->where('course', is_numeric($get('course')) ? (int) $get('course') : null)
                    ->where('semester', is_numeric($get('semester')) ? (int) $get('semester') : null))
                ->validationMessages(['unique' => __('This group already has a journal for the subject in this semester.')]),
            Select::make('teacher_id')
                ->label(__('Teacher'))
                ->relationship('teacher', 'name', fn (Builder $query): Builder => $query->where('role', UserRole::Teacher)->orderBy('name'))
                ->searchable()
                ->preload(),
            TextInput::make('hours')
                ->label(__('Planned hours'))
                ->integer()
                ->minValue(0)
                ->maxValue(1000)
                ->default(72)
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['group', 'subject', 'teacher'])->withCount('lessons'))
            ->defaultSort('group_id')
            ->columns([
                TextColumn::make('group.name')->label(__('Group'))->sortable()->weight('medium'),
                TextColumn::make('course')
                    ->label(__('Semester'))
                    ->formatStateUsing(fn (Journal $record): string => $record->term()->label())
                    ->sortable(['course', 'semester']),
                TextColumn::make('subject.name')->label(__('Subject'))->searchable()->sortable(),
                TextColumn::make('teacher.name')->label(__('Teacher'))->placeholder('—')->sortable(),
                TextColumn::make('lessons_count')
                    ->label(__('Hours'))
                    ->formatStateUsing(fn (mixed $state, Journal $record): string => __(':taught of :planned', [
                        'taught' => (is_numeric($state) ? (int) $state : 0) * config()->integer('journal.lesson_hours'),
                        'planned' => $record->hours,
                    ])),
            ])
            ->filters([
                SelectFilter::make('group')->label(__('Group'))->relationship('group', 'name'),
                SelectFilter::make('teacher')->label(__('Teacher'))->relationship('teacher', 'name'),
            ])
            ->recordActions([
                Action::make('open')
                    ->label(__('Open journal'))
                    ->icon(Heroicon::OutlinedTableCells)
                    ->color('gray')
                    ->url(fn (Journal $record): string => Gradebook::getUrl(['journal' => $record->id])),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    private static function group(mixed $id): ?Group
    {
        return is_numeric($id) ? Group::query()->find((int) $id) : null;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageJournals::route('/'),
        ];
    }
}

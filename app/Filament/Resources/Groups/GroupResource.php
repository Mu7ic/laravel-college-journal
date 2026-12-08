<?php

namespace App\Filament\Resources\Groups;

use App\Enums\UserRole;
use App\Filament\Pages\Statement;
use App\Filament\Resources\Groups\Pages\ManageGroups;
use App\Models\Group;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class GroupResource extends Resource
{
    protected static ?string $model = Group::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('College');
    }

    public static function getModelLabel(): string
    {
        return __('group');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Groups');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label(__('Name'))
                ->required()
                ->unique(ignoreRecord: true)
                ->maxLength(32),
            TextInput::make('course')
                ->label(__('Year of study'))
                ->integer()
                ->minValue(1)
                ->maxValue(5)
                ->default(1)
                ->required(),
            Select::make('curator_id')
                ->label(__('Curator'))
                ->relationship('curator', 'name', fn (Builder $query): Builder => $query->whereIn('role', [UserRole::Admin, UserRole::Teacher])->orderBy('name'))
                ->searchable()
                ->preload(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('curator')->withCount(['students', 'journals']))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label(__('Group'))->searchable()->sortable()->weight('medium'),
                TextColumn::make('course')->label(__('Year of study'))->sortable(),
                TextColumn::make('curator.name')->label(__('Curator'))->placeholder('—'),
                TextColumn::make('students_count')->label(__('Students'))->sortable(),
                TextColumn::make('journals_count')->label(__('Subjects'))->sortable(),
            ])
            ->recordActions([
                Action::make('statement')
                    ->label(__('Statement'))
                    ->icon(Heroicon::OutlinedClipboardDocumentList)
                    ->color('gray')
                    ->url(fn (Group $record): string => Statement::getUrl(['group' => $record->id])),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGroups::route('/'),
        ];
    }
}

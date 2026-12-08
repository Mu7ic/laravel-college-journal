<?php

namespace App\Filament\Resources\Students;

use App\Filament\Resources\Students\Pages\ManageStudents;
use App\Filament\Support\AccountFields;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class StudentResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $slug = 'students';

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('College');
    }

    public static function getModelLabel(): string
    {
        return __('student');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Students');
    }

    /**
     * @return Builder<User>
     */
    public static function getEloquentQuery(): Builder
    {
        return User::query()->students();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            ...AccountFields::make(),
            Select::make('group_id')
                ->label(__('Group'))
                ->relationship('group', 'name', fn (Builder $query): Builder => $query->orderBy('name'))
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('group'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label(__('Student'))->searchable()->sortable()->weight('medium'),
                TextColumn::make('group.name')->label(__('Group'))->badge()->color('gray')->placeholder('—')->sortable(),
                TextColumn::make('email')->label(__('Email'))->searchable(),
            ])
            ->filters([
                SelectFilter::make('group')->label(__('Group'))->relationship('group', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageStudents::route('/'),
        ];
    }
}

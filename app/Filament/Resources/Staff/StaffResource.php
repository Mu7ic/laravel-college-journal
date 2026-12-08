<?php

namespace App\Filament\Resources\Staff;

use App\Enums\UserRole;
use App\Filament\Resources\Staff\Pages\ManageStaff;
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
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class StaffResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $slug = 'staff';

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Settings');
    }

    public static function getModelLabel(): string
    {
        return __('employee');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Staff');
    }

    /**
     * @return Builder<User>
     */
    public static function getEloquentQuery(): Builder
    {
        return User::query()->staff();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            ...AccountFields::make(),
            Select::make('role')
                ->label(__('Role'))
                ->options([
                    UserRole::Teacher->value => UserRole::Teacher->getLabel(),
                    UserRole::Admin->value => UserRole::Admin->getLabel(),
                ])
                ->default(UserRole::Teacher->value)
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount('journals'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label(__('Full name'))->searchable()->sortable()->weight('medium'),
                TextColumn::make('role')->label(__('Role'))->badge()->color('gray'),
                TextColumn::make('journals_count')->label(__('Journals'))->sortable(),
                TextColumn::make('email')->label(__('Email'))->searchable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageStaff::route('/'),
        ];
    }
}

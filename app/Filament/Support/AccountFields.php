<?php

namespace App\Filament\Support;

use Filament\Forms\Components\TextInput;

/**
 * The fields every account has, shared by the student and staff forms.
 */
class AccountFields
{
    /**
     * @return array<TextInput>
     */
    public static function make(): array
    {
        return [
            TextInput::make('name')
                ->label(__('Full name'))
                ->required()
                ->maxLength(255),
            TextInput::make('email')
                ->label(__('Email'))
                ->email()
                ->required()
                ->unique(ignoreRecord: true)
                ->maxLength(255),
            TextInput::make('password')
                ->label(__('Password'))
                ->password()
                ->revealable()
                ->minLength(8)
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->helperText(fn (string $operation) => $operation === 'edit' ? __('Leave empty to keep the current password') : null),
        ];
    }
}

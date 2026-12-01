<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Validation\ValidationException;

class AdminLogin extends BaseLogin
{
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('correo')
            ->label('Correo electrónico')
            ->email()
            ->required()
            ->autocomplete()
            ->autofocus();
    }

    protected function getRememberFormComponent(): Component
    {
        return Checkbox::make('remember')
            ->default(false)
            ->hidden()
            ->dehydrated(false);
    }

    protected function getCredentialsFromFormData(#[\SensitiveParameter] array $data): array
    {
        return [
            'correo' => $data['correo'],
            'password' => $data['password'],
        ];
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.correo' => __('filament-panels::auth/pages/login.messages.failed'),
        ]);
    }
}

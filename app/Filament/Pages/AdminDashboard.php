<?php

namespace App\Filament\Pages;

use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;

class AdminDashboard extends BaseDashboard
{
    protected static ?string $title = 'Resumen';

    protected static ?string $navigationLabel = 'Dashboard';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('home')
                ->label('Volver al inicio')
                ->icon('heroicon-o-arrow-left')
                ->color('primary')
                ->url(route('home')),
        ];
    }
}

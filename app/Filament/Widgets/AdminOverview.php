<?php

namespace App\Filament\Widgets;

use App\Models\Categoria;
use App\Models\Pedido;
use App\Models\Producto;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Productos', Producto::count())
                ->description('Productos registrados')
                ->icon('heroicon-o-cube'),
            Stat::make('Disponibles', Producto::where('disponible', true)->count())
                ->description('Visibles en el catálogo')
                ->icon('heroicon-o-check-circle'),
            Stat::make('Categorías activas', Categoria::where('activa', true)->count())
                ->description('Categorías del menú')
                ->icon('heroicon-o-tag'),
            Stat::make('Pedidos pendientes', Pedido::where('estado', 'pendiente')->count())
                ->description('Pendientes de preparación')
                ->icon('heroicon-o-clipboard-document-list'),
        ];
    }
}

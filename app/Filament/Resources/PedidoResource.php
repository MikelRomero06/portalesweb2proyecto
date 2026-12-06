<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PedidoResource\Pages;
use App\Models\Pedido;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PedidoResource extends Resource
{
    protected static ?string $model = Pedido::class;

    protected static ?string $slug = 'pedidos';

    protected static ?string $navigationLabel = 'Pedidos';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|\UnitEnum|null $navigationGroup = 'Ventas';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('estado')
                    ->label('Estado del pedido')
                    ->options(self::statusOptions())
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('fecha_pedido', 'desc')
            ->columns([
                TextColumn::make('id_pedido')
                    ->label('Pedido')
                    ->formatStateUsing(fn (int $state): string => '#'.$state)
                    ->sortable(),
                TextColumn::make('usuario.nombre')
                    ->label('Cliente')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('fecha_pedido')
                    ->label('Fecha del pedido')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('fecha_entrega')
                    ->label('Entrega')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('tipo_entrega')
                    ->label('Tipo de entrega')
                    ->formatStateUsing(fn (string $state): string => $state === 'domicilio' ? 'A domicilio' : 'Recoger'),
                TextColumn::make('total')
                    ->label('Total')
                    ->money('HNL')
                    ->sortable(),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::statusOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'pendiente' => 'warning',
                        'en_preparacion' => 'info',
                        'listo' => 'primary',
                        'entregado' => 'success',
                        'cancelado' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options(self::statusOptions())
                    ->default('pendiente'),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Cambiar estado'),
                Action::make('markDelivered')
                    ->label('Marcar entregado')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Pedido $record): bool => ! in_array($record->estado, ['entregado', 'cancelado'], true))
                    ->successNotificationTitle('Pedido marcado como entregado')
                    ->action(fn (Pedido $record) => $record->update(['estado' => 'entregado'])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPedidos::route('/'),
            'edit' => Pages\EditPedido::route('/{record}/edit'),
        ];
    }

    private static function statusOptions(): array
    {
        return [
            'pendiente' => 'Pendiente',
            'en_preparacion' => 'En preparación',
            'listo' => 'Listo para entregar',
            'entregado' => 'Entregado',
            'cancelado' => 'Cancelado',
        ];
    }
}

<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PedidoResource\Pages;
use App\Models\DetallePedido;
use App\Models\Pedido;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PedidoResource extends Resource
{
    protected static ?string $model = Pedido::class;

    protected static ?string $slug = 'pedidos';

    protected static ?string $navigationLabel = 'Pedidos';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|\UnitEnum|null $navigationGroup = 'Ventas';

    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['usuario', 'detalles.producto']);
    }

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

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del cliente')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('usuario.nombre')
                            ->label('Nombre')
                            ->getStateUsing(fn (Pedido $record): ?string => $record->usuario?->nombre),
                        TextEntry::make('usuario.correo')
                            ->label('Correo electrónico')
                            ->getStateUsing(fn (Pedido $record): ?string => $record->usuario?->correo),
                        TextEntry::make('usuario.telefono')
                            ->label('Teléfono')
                            ->getStateUsing(fn (Pedido $record): ?string => $record->usuario?->telefono)
                            ->placeholder('No proporcionado'),
                        TextEntry::make('usuario.direccion')
                            ->label('Dirección registrada')
                            ->getStateUsing(fn (Pedido $record): ?string => $record->usuario?->direccion)
                            ->placeholder('No proporcionada'),
                    ]),
                Section::make('Datos del pedido')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('direccion_entrega')
                            ->label('Dirección de entrega')
                            ->getStateUsing(fn (Pedido $record): ?string => filled($record->direccion_entrega)
                                ? $record->direccion_entrega
                                : $record->usuario?->direccion)
                            ->placeholder('No especificada'),
                        TextEntry::make('tipo_entrega')
                            ->label('Tipo de entrega')
                            ->formatStateUsing(fn (?string $state): string => match ($state) {
                                'domicilio' => 'A domicilio',
                                'recoger' => 'Recoger en el negocio',
                                default => 'No especificado',
                            }),
                        TextEntry::make('metodo_pago')
                            ->label('Método de pago')
                            ->placeholder('No especificado'),
                        TextEntry::make('fecha_pedido')
                            ->label('Fecha del pedido')
                            ->dateTime('d/m/Y H:i'),
                        TextEntry::make('fecha_entrega')
                            ->label('Fecha de entrega')
                            ->dateTime('d/m/Y H:i'),
                        TextEntry::make('costo_envio')
                            ->label('Costo de envío')
                            ->money('HNL'),
                        TextEntry::make('total')
                            ->label('Total')
                            ->money('HNL'),
                        TextEntry::make('estado')
                            ->label('Estado')
                            ->formatStateUsing(fn (?string $state): string => self::statusOptions()[$state] ?? $state ?? 'Sin estado'),
                    ]),
                RepeatableEntry::make('detalles')
                    ->label('Productos del pedido')
                    ->getStateUsing(fn (Pedido $record): array => $record->detalles
                        ->map(fn (DetallePedido $detalle): array => [
                            'producto' => ['nombre' => $detalle->producto?->nombre],
                            'cantidad' => $detalle->cantidad,
                            'precio_unitario' => $detalle->precio_unitario,
                            'subtotal' => $detalle->subtotal,
                            'sabor' => $detalle->sabor,
                            'tamano' => $detalle->tamano,
                            'mensaje_pastel' => $detalle->mensaje_pastel,
                            'detalles_especiales' => $detalle->detalles_especiales,
                        ])
                        ->all())
                    ->schema([
                        TextEntry::make('producto.nombre')
                            ->label('Producto')
                            ->placeholder('Producto no disponible'),
                        TextEntry::make('cantidad')
                            ->label('Cantidad'),
                        TextEntry::make('precio_unitario')
                            ->label('Precio unitario')
                            ->money('HNL'),
                        TextEntry::make('subtotal')
                            ->label('Subtotal')
                            ->money('HNL'),
                        TextEntry::make('sabor')
                            ->label('Sabor')
                            ->placeholder('—'),
                        TextEntry::make('tamano')
                            ->label('Tamaño')
                            ->placeholder('—'),
                        TextEntry::make('mensaje_pastel')
                            ->label('Mensaje del pastel')
                            ->placeholder('—'),
                        TextEntry::make('detalles_especiales')
                            ->label('Detalles especiales')
                            ->placeholder('—'),
                    ]),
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
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => self::statusOptions()[$state] ?? $state ?? 'Sin estado')
                    ->color(fn (?string $state): string => match ($state) {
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
                ViewAction::make()
                    ->label('Ver pedido')
                    ->extraModalFooterActions([
                        Action::make('changeStatus')
                            ->label('Cambiar estado')
                            ->icon('heroicon-o-arrow-path')
                            ->color('primary')
                            ->schema([
                                Select::make('estado')
                                    ->label('Estado del pedido')
                                    ->options(self::statusOptions())
                                    ->rules(['in:'.implode(',', array_keys(self::statusOptions()))])
                                    ->required(),
                            ])
                            ->modalSubmitActionLabel('Guardar estado')
                            ->successNotificationTitle('Estado del pedido actualizado')
                            ->action(function (Pedido $record, array $data): void {
                                $record->update(['estado' => $data['estado']]);
                            }),
                    ]),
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

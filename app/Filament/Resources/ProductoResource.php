<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductoResource\Pages;
use App\Models\Categoria;
use App\Models\Producto;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class ProductoResource extends Resource
{
    protected static ?string $model = Producto::class;

    protected static ?string $navigationLabel = 'Productos';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-plus-circle';

    protected static string|\UnitEnum|null $navigationGroup = 'Catálogo';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nombre')
                    ->label('Nombre')
                    ->required()
                    ->maxLength(100)
                    ->rules(fn (Get $get, ?Producto $record): array => [
                        Rule::unique('productos', 'nombre')
                            ->where('id_categoria', $get('id_categoria'))
                            ->ignore($record?->id_producto, 'id_producto'),
                    ]),
                Select::make('id_categoria')
                    ->label('Categoría')
                    ->options(fn (?Producto $record): array => Categoria::query()
                        ->where(fn ($query) => $query
                            ->where('activa', true)
                            ->when($record, fn ($query) => $query->orWhere('id_categoria', $record->id_categoria)))
                        ->orderBy('nombre')
                        ->pluck('nombre', 'id_categoria')
                        ->all())
                    ->searchable()
                    ->required(),
                Textarea::make('descripcion')
                    ->label('Descripción')
                    ->rows(4),
                TextInput::make('precio')
                    ->label('Precio')
                    ->numeric()
                    ->minValue(0.01)
                    ->step(0.01)
                    ->required(),
                FileUpload::make('imagen_url')
                    ->label('Imagen')
                    ->image()
                    ->disk('public')
                    ->directory('menu')
                    ->visibility('public')
                    ->maxSize(5120)
                    ->formatStateUsing(function (?string $state, ?Producto $record): ?string {
                        $path = $record?->getRawOriginal('imagen_url') ?: $state;

                        if (! $path) {
                            return null;
                        }

                        $path = str_replace('\\', '/', $path);

                        if (Str::startsWith($path, 'public/images/')) {
                            return Str::after($path, 'public/');
                        }

                        if (Str::startsWith($path, 'storage/app/public/')) {
                            return Str::after($path, 'storage/app/public/');
                        }

                        return Str::startsWith($path, 'storage/')
                            ? Str::after($path, 'storage/')
                            : ltrim($path, '/');
                    }),
                Toggle::make('disponible')
                    ->label('Disponible')
                    ->default(true),
                Toggle::make('es_personalizable')
                    ->label('Personalizable')
                    ->default(false),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nombre')
                    ->label('Producto')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('categoria.nombre')
                    ->label('Categoría')
                    ->sortable(),
                TextColumn::make('precio')
                    ->label('Precio')
                    ->money('HNL')
                    ->sortable(),
                IconColumn::make('disponible')
                    ->label('Disponible')
                    ->boolean(),
                IconColumn::make('es_personalizable')
                    ->label('Personalizable')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('id_categoria')
                    ->label('Categoría')
                    ->options(fn (): array => Categoria::query()
                        ->orderBy('nombre')
                        ->pluck('nombre', 'id_categoria')
                        ->all()),
                TernaryFilter::make('disponible')
                    ->label('Disponibilidad'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Agregar producto'),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Editar'),
                DeleteAction::make()
                    ->label('Eliminar')
                    ->disabled(fn (Producto $record): bool => $record->carritoItems()->exists()
                        || $record->detallePedidos()->exists()
                        || $record->resenas()->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProductos::route('/'),
            'create' => Pages\CreateProducto::route('/create'),
            'edit' => Pages\EditProducto::route('/{record}/edit'),
        ];
    }
}

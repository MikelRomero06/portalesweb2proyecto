<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductoResource\Pages;
use App\Models\Categoria;
use App\Models\Producto;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class ProductoResource extends Resource
{
    protected static ?string $model = Producto::class;

    protected static ?string $navigationLabel = 'Agregar producto';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-plus-circle';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nombre')
                    ->label('Nombre')
                    ->required()
                    ->maxLength(100)
                    ->rules(fn (Get $get): array => [
                        Rule::unique('productos', 'nombre')
                            ->where('id_categoria', $get('id_categoria')),
                    ]),
                Select::make('id_categoria')
                    ->label('Categoría')
                    ->options(fn (): array => Categoria::query()
                        ->where('activa', true)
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
                    ->maxSize(5120),
                Toggle::make('disponible')
                    ->label('Disponible')
                    ->default(true),
                Toggle::make('es_personalizable')
                    ->label('Personalizable')
                    ->default(false),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\CreateProducto::route('/'),
        ];
    }
}

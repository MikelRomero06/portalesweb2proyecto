<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\Seeder;

class ProductoSeeder extends Seeder
{
    public function run(): void
    {
        $categorias = Categoria::pluck('id_categoria', 'nombre');

        $productos = [
            'Chocolate' => [
                ['Chocolate clásico', 30],
                ['Oreo', 35],
                ['Chocolate y mantequilla de maní', 40],
                ['Chocolate y pistacho', 55],
                ['Triple chocolate', 40],
                ['Coffee chocolate', 35],
                ["S'mores", 35],
                ['Red Velvet', 30],
                ['Almond chocolate', 35],
            ],
            'Vainilla' => [
                ['Vainilla clásica', 30],
                ['Vainilla y manzanilla', 35],
                ['Vainilla y chispas de chocolate', 40],
                ['Vainilla y dulce de leche', 40],
                ['Vainilla y coco', 35],
                ['Vanilla funfetti', 40],
                ['Salted caramel', 45],
            ],
            'Sabores Extra' => [
                ['Limon', 30],
                ['Fresa', 35],
                ['Canela', 30],
                ['Galletas de avena', 45],
                ['Chai', 45],
                ['Jengibre', 35],
            ],
            'Magdalenas' => [
                ['Red Velvet', 50],
                ['Vainilla', 50],
                ['Chocolate', 50],
                ['Limón', 50],
                ['Azucaradas', 45],
            ],
            'Brownies' => [
                ['Clásicos', 30],
                ['Doble chocolate', 40],
                ['Triple chocolate', 50],
                ['Oreo', 35],
                ['Dulce de leche', 35],
                ["M&m's", 45],
                ['Brookies', 60],
            ],
            'Cakepops' => [
                ['Vainilla', 35],
                ['Chocolate', 35],
                ['Fresa', 40],
                ['Red Velvet', 40],
            ],
        ];

        foreach ($productos as $categoria => $sabores) {
            foreach ($sabores as [$nombre, $precio]) {
                Producto::updateOrCreate(
                    [
                        'id_categoria' => $categorias[$categoria],
                        'nombre' => $nombre,
                    ],
                    [
                        'descripcion' => $categoria === 'Cakepops'
                            ? 'Sencillo. Precio sujeto al diseño elegido.'
                            : null,
                        'precio' => $precio,
                        'imagen_url' => null,
                        'disponible' => true,
                        'es_personalizable' => $categoria === 'Cakepops',
                    ]
                );
            }
        }
    }
}
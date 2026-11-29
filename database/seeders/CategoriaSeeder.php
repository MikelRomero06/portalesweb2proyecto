<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;

class CategoriaSeeder extends Seeder
{
    public function run(): void
    {
        $categorias = [
            'Cookies' => ['Chocolate', 'Vainilla', 'Sabores Extra'],
            'Postres' => ['Magdalenas', 'Brownies', 'Cakepops'],
        ];

        foreach ($categorias as $nombre => $subcategorias) {
            $categoria = Categoria::updateOrCreate(
                ['nombre' => $nombre],
                ['nombre' => $nombre, 'parent_id' => null, 'activa' => true]
            );

            foreach ($subcategorias as $subcategoria) {
                Categoria::updateOrCreate(
                    ['nombre' => $subcategoria],
                    [
                        'nombre' => $subcategoria,
                        'parent_id' => $categoria->id_categoria,
                        'activa' => true,
                    ]
                );
            }
        }
    }
}
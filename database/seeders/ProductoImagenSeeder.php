<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ProductoImagenSeeder extends Seeder
{
    public function run(): void
    {
        $imagesByCategory = [
            'Chocolate' => 'choco_pista.png',
            'Vainilla' => 'cc.png',
            'Sabores Extra' => 'cupcakes.png',
            'Magdalenas' => 'magdalenas2.png',
            'Brownies' => 'brownie.png',
            'Cakepops' => 'cakepops.png',
        ];

        $categoryIds = Categoria::query()
            ->whereIn('nombre', array_keys($imagesByCategory))
            ->pluck('id_categoria', 'nombre');
        $disk = Storage::disk('public');

        foreach ($imagesByCategory as $categoryName => $filename) {
            if (! $categoryIds->has($categoryName)) {
                throw new RuntimeException("No se encontró la categoría [{$categoryName}] para asignar imágenes.");
            }

            $source = public_path("images/{$filename}");
            $destination = "images/{$filename}";

            if (! is_file($source)) {
                throw new RuntimeException("No se encontró el archivo de imagen [{$source}].");
            }

            if (! $disk->exists($destination)) {
                $contents = file_get_contents($source);

                if ($contents === false || ! $disk->put($destination, $contents)) {
                    throw new RuntimeException("No se pudo copiar la imagen [{$source}] al disco público.");
                }
            }

            Producto::query()
                ->where('id_categoria', $categoryIds[$categoryName])
                ->where(fn ($query) => $query
                    ->whereNull('imagen_url')
                    ->orWhere('imagen_url', ''))
                ->update(['imagen_url' => $destination]);
        }
    }
}

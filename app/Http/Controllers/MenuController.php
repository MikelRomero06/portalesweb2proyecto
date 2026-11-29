<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MenuController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'categoria' => ['nullable', 'integer', 'exists:categorias,id_categoria'],
            'precio_min' => ['nullable', 'numeric', 'min:0'],
            'precio_max' => ['nullable', 'numeric', 'min:0'],
        ]);

        $products = Producto::visibleInCatalog()
            ->with('categoria')
            ->when($filters['buscar'] ?? null, fn ($query, $term) => $query->where('nombre', 'like', '%'.$term.'%'))
            ->when(isset($filters['precio_min']), fn ($query) => $query->where('precio', '>=', $filters['precio_min']))
            ->when(isset($filters['precio_max']), fn ($query) => $query->where('precio', '<=', $filters['precio_max']))
            ->when(isset($filters['categoria']), function ($query) use ($filters) {
                $categoryId = (int) $filters['categoria'];
                $query->where(function ($products) use ($categoryId) {
                    $products->where('id_categoria', $categoryId)
                        ->orWhereHas('categoria', fn ($category) => $category->where('parent_id', $categoryId));
                });
            })
            ->orderBy('nombre')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Menu/Index', [
            'products' => $products,
            'categories' => Categoria::with([
                'subcategorias' => fn ($query) => $query->where('activa', true),
            ])
                ->whereNull('parent_id')
                ->where('activa', true)
                ->orderBy('nombre')
                ->get(),
            'filters' => [
                'buscar' => $filters['buscar'] ?? '',
                'categoria' => $filters['categoria'] ?? '',
                'precio_min' => $filters['precio_min'] ?? '',
                'precio_max' => $filters['precio_max'] ?? '',
            ],
        ]);
    }

    public function show(Producto $producto): Response
    {
        $producto->loadMissing('categoria.padre');
        abort_unless(
            $producto->disponible
            && $producto->categoria?->activa
            && (! $producto->categoria->parent_id || $producto->categoria->padre?->activa),
            404
        );

        return Inertia::render('Menu/Show', [
            'product' => $producto->load([
                'categoria',
                'resenas' => fn ($query) => $query
                    ->with('usuario:id_usuario,nombre')
                    ->latest('fecha'),
            ]),
            'relatedProducts' => Producto::with('categoria')
                ->where('id_categoria', $producto->id_categoria)
                ->where('id_producto', '!=', $producto->id_producto)
                ->where('disponible', true)
                ->take(4)
                ->get(),
        ]);
    }
}

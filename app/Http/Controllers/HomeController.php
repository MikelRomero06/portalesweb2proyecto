<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Producto;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Home/Index', [
            'categories' => Categoria::with([
                'subcategorias' => fn ($query) => $query->where('activa', true),
            ])
                ->whereNull('parent_id')
                ->where('activa', true)
                ->orderBy('nombre')
                ->get(),
            'featuredProducts' => Producto::with('categoria')
                ->where('disponible', true)
                ->latest()
                ->take(8)
                ->get(),
        ]);
    }
}

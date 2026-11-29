<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Usuario;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'products' => Producto::count(),
                'customers' => Usuario::whereHas('rol', fn ($query) => $query->where('nombre', 'cliente'))->count(),
                'pendingOrders' => Pedido::where('estado', 'pendiente')->count(),
                'sales' => (float) Pedido::whereNotIn('estado', ['cancelado'])->sum('total'),
            ],
            'recentOrders' => Pedido::with('usuario')
                ->latest('fecha_pedido')
                ->take(8)
                ->get(),
        ]);
    }
}

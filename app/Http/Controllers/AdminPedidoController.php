<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminPedidoController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'estado' => ['nullable', 'in:pendiente,en_preparacion,listo,entregado,cancelado'],
        ]);

        return Inertia::render('Admin/Orders', [
            'orders' => Pedido::with('usuario')
                ->when($filters['estado'] ?? null, fn ($query, $state) => $query->where('estado', $state))
                ->latest('fecha_pedido')
                ->paginate(15)
                ->withQueryString(),
            'filters' => $filters,
            'statuses' => ['pendiente', 'en_preparacion', 'listo', 'entregado', 'cancelado'],
        ]);
    }

    public function update(Request $request, Pedido $pedido): RedirectResponse
    {
        $data = $request->validate([
            'estado' => ['required', 'in:pendiente,en_preparacion,listo,entregado,cancelado'],
        ]);

        $pedido->update($data);

        return back()->with('success', 'Estado del pedido actualizado.');
    }
}

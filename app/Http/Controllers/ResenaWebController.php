<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\Resena;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResenaWebController extends Controller
{
    public function store(Request $request, Producto $producto): RedirectResponse
    {
        abort_unless($producto->disponible, 404);

        $data = $request->validate([
            'calificacion' => ['required', 'integer', 'between:1,5'],
            'comentario' => ['nullable', 'string', 'max:500'],
        ]);

        Resena::create([
            'id_usuario' => Auth::id(),
            'id_producto' => $producto->id_producto,
            'calificacion' => $data['calificacion'],
            'comentario' => $data['comentario'] ?? null,
            'fecha' => now(),
        ]);

        return back()->with('success', 'Gracias por compartir tu opinión.');
    }
}

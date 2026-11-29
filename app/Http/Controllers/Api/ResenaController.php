<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\AuthorizesApiOwnership;
use App\Http\Controllers\Controller;
use App\Models\Producto;
use App\Models\Resena;
use Illuminate\Http\Request;

class ResenaController extends Controller
{
    use AuthorizesApiOwnership;

    public function index(Request $request)
    {
        $query = Resena::with(['usuario:id_usuario,nombre', 'producto']);

        if ($request->filled('id_producto')) {
            $filters = $request->validate([
                'id_producto' => ['integer', 'exists:productos,id_producto'],
            ]);
            $query->where('id_producto', $filters['id_producto']);
        }

        return response()->json($query->orderByDesc('fecha')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'id_usuario' => ['sometimes', 'integer', 'exists:usuarios,id_usuario'],
            'id_producto' => ['required', 'integer', 'exists:productos,id_producto'],
            'calificacion' => ['required', 'integer', 'between:1,5'],
            'comentario' => ['nullable', 'string', 'max:500'],
        ]);
        if (isset($data['id_usuario'])) {
            abort_unless(
                (string) $data['id_usuario'] === (string) $request->user()->getAuthIdentifier(),
                404
            );
        }
        Producto::visibleInCatalog()
            ->findOrFail($data['id_producto']);

        $data['id_usuario'] = $request->user()->getAuthIdentifier();
        $data['fecha'] = now();

        $resena = Resena::create($data);

        return response()->json($resena->load(['usuario:id_usuario,nombre', 'producto']), 201);
    }

    public function show($id)
    {
        return response()->json(Resena::with(['usuario:id_usuario,nombre', 'producto'])->findOrFail($id));
    }

    public function update(Request $request, $id)
    {
        $resena = Resena::findOrFail($id);
        $this->authorizeOwnerOrAdministrator($resena->id_usuario);

        $data = $request->validate([
            'calificacion' => 'sometimes|integer|min:1|max:5',
            'comentario' => 'nullable|string|max:500',
        ]);

        $resena->update($data);

        return response()->json($resena->load(['usuario:id_usuario,nombre', 'producto']));
    }

    public function destroy($id)
    {
        $resena = Resena::findOrFail($id);
        $this->authorizeOwnerOrAdministrator($resena->id_usuario);
        $resena->delete();

        return response()->json(['message' => 'Reseña eliminada']);
    }
}
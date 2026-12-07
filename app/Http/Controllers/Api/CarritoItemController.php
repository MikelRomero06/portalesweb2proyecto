<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\AuthorizesApiOwnership;
use App\Http\Controllers\Controller;
use App\Models\CarritoItem;
use App\Models\Producto;
use Illuminate\Http\Request;

class CarritoItemController extends Controller
{
    use AuthorizesApiOwnership;

    public function index(Request $request)
    {
        $filters = $request->validate([
            'id_usuario' => ['sometimes', 'integer', 'exists:usuarios,id_usuario'],
        ]);
        $query = CarritoItem::with('producto');

        if (! $this->isAdministrator()) {
            $this->authorizeOwnerOrAdministrator($filters['id_usuario'] ?? $request->user()->getAuthIdentifier());
        }
        if (isset($filters['id_usuario'])) {
            $query->where('id_usuario', $filters['id_usuario']);
        } elseif (! $this->isAdministrator()) {
            $query->where('id_usuario', $request->user()->getAuthIdentifier());
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'id_usuario' => ['sometimes', 'integer', 'exists:usuarios,id_usuario'],
            'id_producto' => ['required', 'integer', 'exists:productos,id_producto'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:99'],
            'personalizacion' => ['nullable', 'string', 'max:2000'],
        ]);
        if (isset($data['id_usuario'])) {
            abort_unless(
                (string) $data['id_usuario'] === (string) $request->user()->getAuthIdentifier(),
                404
            );
        }
        $product = Producto::visibleInCatalog()
            ->findOrFail($data['id_producto']);

        $item = CarritoItem::create([
            'id_usuario' => $request->user()->getAuthIdentifier(),
            'id_producto' => $product->id_producto,
            'cantidad' => $data['cantidad'],
            'personalizacion' => $data['personalizacion'] ?? null,
        ]);

        return response()->json($item->load('producto'), 201);
    }

    public function show($id)
    {
        $item = CarritoItem::with('producto')->findOrFail($id);
        $this->authorizeOwnerOrAdministrator($item->id_usuario);

        return response()->json($item);
    }

    public function update(Request $request, $id)
    {
        $item = CarritoItem::findOrFail($id);
        $this->authorizeOwnerOrAdministrator($item->id_usuario);

        $data = $request->validate([
            'cantidad' => ['sometimes', 'integer', 'min:1', 'max:99'],
            'personalizacion' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);

        $item->update($data);

        return response()->json($item->load('producto'));
    }

    public function destroy($id)
    {
        $item = CarritoItem::findOrFail($id);
        $this->authorizeOwnerOrAdministrator($item->id_usuario);
        $item->delete();

        return response()->json(['message' => 'Producto quitado del carrito']);
    }
}
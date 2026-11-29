<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Concerns\AuthorizesApiOwnership;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductoController extends Controller
{
    use AuthorizesApiOwnership;

    public function index(Request $request)
    {
        $filters = $request->validate([
            'buscar' => ['sometimes', 'string', 'max:100'],
            'id_categoria' => ['sometimes', 'integer', 'exists:categorias,id_categoria'],
            'precio_min' => ['sometimes', 'numeric', 'min:0'],
            'precio_max' => ['sometimes', 'numeric', 'min:0'],
            'disponible' => ['sometimes', 'boolean'],
            'es_personalizable' => ['sometimes', 'boolean'],
        ]);

        $query = Producto::with('categoria');

        if (! $this->isAdministrator()) {
            $query->visibleInCatalog();
        }

        if (!empty($filters['buscar'])) {
            $query->where('nombre', 'like', '%' . $filters['buscar'] . '%');
        }

        if (isset($filters['id_categoria'])) {
            $categoryId = $filters['id_categoria'];
            $query->where(function ($products) use ($categoryId) {
                $products->where('id_categoria', $categoryId)
                    ->orWhereHas('categoria', fn ($category) => $category->where('parent_id', $categoryId));
            });
        }

        if (isset($filters['precio_min'])) {
            $query->where('precio', '>=', $filters['precio_min']);
        }

        if (isset($filters['precio_max'])) {
            $query->where('precio', '<=', $filters['precio_max']);
        }

        if ($this->isAdministrator() && isset($filters['disponible'])) {
            $query->where('disponible', $filters['disponible']);
        }

        if (isset($filters['es_personalizable'])) {
            $query->where('es_personalizable', $filters['es_personalizable']);
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'id_categoria' => ['required', 'integer', 'exists:categorias,id_categoria'],
            'nombre' => [
                'required',
                'string',
                'max:100',
                Rule::unique('productos', 'nombre')->where('id_categoria', $request->input('id_categoria')),
            ],
            'descripcion' => ['nullable', 'string'],
            'precio' => ['required', 'numeric', 'min:0.01'],
            'imagen_url' => ['nullable', 'string', 'max:255'],
            'disponible' => ['sometimes', 'boolean'],
            'es_personalizable' => ['sometimes', 'boolean'],
        ]);

        $producto = Producto::create($data);

        return response()->json($producto->load('categoria'), 201);
    }

    public function show($id)
    {
        $query = Producto::with([
            'categoria',
            'resenas.usuario:id_usuario,nombre',
        ]);
        if (! $this->isAdministrator()) {
            $query->visibleInCatalog();
        }

        return response()->json($query->findOrFail($id));
    }

    public function update(Request $request, $id)
    {
        $producto = Producto::findOrFail($id);

        $data = $request->validate([
            'id_categoria' => ['sometimes', 'integer', 'exists:categorias,id_categoria'],
            'nombre' => [
                'sometimes',
                'string',
                'max:100',
                Rule::unique('productos', 'nombre')
                    ->where('id_categoria', $request->input('id_categoria', $producto->id_categoria))
                    ->ignore($producto->id_producto, 'id_producto'),
            ],
            'descripcion' => ['sometimes', 'nullable', 'string'],
            'precio' => ['sometimes', 'numeric', 'min:0.01'],
            'imagen_url' => ['sometimes', 'nullable', 'string', 'max:255'],
            'disponible' => ['sometimes', 'boolean'],
            'es_personalizable' => ['sometimes', 'boolean'],
        ]);
        $targetName = $data['nombre'] ?? $producto->nombre;
        $targetCategoryId = $data['id_categoria'] ?? $producto->id_categoria;
        if (Producto::where('id_categoria', $targetCategoryId)
            ->where('nombre', $targetName)
            ->where('id_producto', '!=', $producto->id_producto)
            ->exists()) {
            throw ValidationException::withMessages([
                'nombre' => 'Ya existe un producto con ese nombre en la categoría seleccionada.',
            ]);
        }

        $producto->update($data);

        return response()->json($producto->load('categoria'));
    }

    public function destroy($id)
    {
        $producto = Producto::findOrFail($id);
        if (
            $producto->detallePedidos()->exists()
            || $producto->carritoItems()->exists()
            || $producto->resenas()->exists()
        ) {
            return response()->json(['message' => 'No se puede eliminar un producto incluido en un carrito o pedido, o con reseñas.'], 409);
        }
        $producto->delete();

        return response()->json(['message' => 'Producto eliminado']);
    }

    public function imagen(Request $request, $id)
    {
        $data = $request->validate([
            'imagen' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $producto = Producto::findOrFail($id);
        $producto->update([
            'imagen_url' => Storage::disk('public')->putFile('menu', $data['imagen']),
        ]);

        return response()->json($producto->load('categoria'));
    }
}
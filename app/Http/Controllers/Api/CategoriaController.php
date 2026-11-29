<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Concerns\AuthorizesApiOwnership;
use App\Models\Categoria;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoriaController extends Controller
{
    use AuthorizesApiOwnership;

    public function index()
    {
        $query = Categoria::with([
            'subcategorias' => fn ($categories) => $categories->where('activa', true),
            'padre' => fn ($category) => $category->where('activa', true),
        ]);

        if (! $this->isAdministrator()) {
            $query->where('activa', true)
                ->where(fn ($categories) => $categories
                    ->whereNull('parent_id')
                    ->orWhereHas('padre', fn ($parent) => $parent->where('activa', true)));
        }

        return response()->json($query->get());
    }

    public function menu()
    {
        return response()->json(
            Categoria::with([
                'productos' => fn ($products) => $products->visibleInCatalog(),
                'subcategorias' => fn ($query) => $query
                    ->where('activa', true)
                    ->with(['productos' => fn ($products) => $products->visibleInCatalog()]),
            ])
                ->whereNull('parent_id')
                ->where('activa', true)
                ->get()
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:categorias,id_categoria'],
            'nombre' => ['required', 'string', 'max:50', 'unique:categorias,nombre'],
            'activa' => ['sometimes', 'boolean'],
        ]);
        $this->ensureParentIsRoot($data['parent_id'] ?? null);

        $categoria = Categoria::create($data);

        return response()->json($categoria, 201);
    }

    public function show($id)
    {
        $categoria = Categoria::findOrFail($id);
        abort_unless(
            $this->isAdministrator()
            || ($categoria->activa && (! $categoria->parent_id || $categoria->padre?->activa)),
            404
        );

        return response()->json($categoria->load([
            'subcategorias' => fn ($categories) => $categories->where('activa', true),
            'padre' => fn ($category) => $category->where('activa', true),
        ]));
    }

    public function update(Request $request, $id)
    {
        $categoria = Categoria::findOrFail($id);

        $data = $request->validate([
            'parent_id' => ['sometimes', 'nullable', 'integer', 'exists:categorias,id_categoria'],
            'nombre' => [
                'sometimes',
                'string',
                'max:50',
                Rule::unique('categorias', 'nombre')->ignore($categoria->id_categoria, 'id_categoria'),
            ],
            'activa' => ['sometimes', 'boolean'],
        ]);

        if (isset($data['parent_id']) && (int) $data['parent_id'] === $categoria->id_categoria) {
            return response()->json(['message' => 'Una categoría no puede ser su propia categoría padre.'], 422);
        }
        $this->ensureParentIsRoot($data['parent_id'] ?? null);

        if (! $categoria->parent_id && isset($data['parent_id']) && $categoria->subcategorias()->exists()) {
            return response()->json(['message' => 'Una categoría con subcategorías no puede ser una subcategoría.'], 422);
        }
        if ($categoria->parent_id && isset($data['parent_id']) && (int) $data['parent_id'] !== $categoria->parent_id) {
            return response()->json(['message' => 'Las subcategorías no se pueden mover a otra categoría.'], 422);
        }

        $categoria->update($data);

        return response()->json($categoria);
    }

    public function destroy($id)
    {
        $categoria = Categoria::findOrFail($id);
        if ($categoria->productos()->exists() || $categoria->subcategorias()->exists()) {
            return response()->json(['message' => 'No se puede eliminar una categoría con productos o subcategorías.'], 409);
        }
        $categoria->delete();

        return response()->json(['message' => 'Categoría eliminada']);
    }

    private function ensureParentIsRoot(?int $parentId): void
    {
        if ($parentId && Categoria::whereKey($parentId)->whereNotNull('parent_id')->exists()) {
            abort(422, 'Las subcategorías solo pueden depender de una categoría principal.');
        }
    }
}
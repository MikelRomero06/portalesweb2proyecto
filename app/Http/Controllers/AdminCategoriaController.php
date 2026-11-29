<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AdminCategoriaController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Categories', [
            'categories' => Categoria::with('padre')->orderBy('nombre')->get(),
            'parents' => Categoria::whereNull('parent_id')->orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $this->ensureParentIsRoot($data['parent_id'] ?? null);
        Categoria::create($data);

        return back()->with('success', 'Categoría creada.');
    }

    public function update(Request $request, Categoria $categoria): RedirectResponse
    {
        $data = $this->validatedData($request, $categoria);
        $this->ensureParentIsRoot($data['parent_id'] ?? null);
        if (isset($data['parent_id']) && (int) $data['parent_id'] === $categoria->id_categoria) {
            throw ValidationException::withMessages(['parent_id' => 'Una categoría no puede ser su propia subcategoría.']);
        }

        if (! $categoria->parent_id && isset($data['parent_id']) && $categoria->subcategorias()->exists()) {
            throw ValidationException::withMessages(['parent_id' => 'Una categoría con subcategorías no puede convertirse en subcategoría.']);
        }

        if ($categoria->parent_id && isset($data['parent_id']) && (int) $data['parent_id'] !== $categoria->parent_id) {
            throw ValidationException::withMessages(['parent_id' => 'Edita las subcategorías desde su categoría principal.']);
        }

        $categoria->update($data);

        return back()->with('success', 'Categoría actualizada.');
    }

    public function destroy(Categoria $categoria): RedirectResponse
    {
        if ($categoria->productos()->exists() || $categoria->subcategorias()->exists()) {
            throw ValidationException::withMessages([
                'categoria' => 'No se puede eliminar una categoría que contiene productos o subcategorías.',
            ]);
        }

        $categoria->delete();

        return back()->with('success', 'Categoría eliminada.');
    }

    private function validatedData(Request $request, ?Categoria $categoria = null): array
    {
        return $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:categorias,id_categoria'],
            'nombre' => [
                'required',
                'string',
                'max:50',
                Rule::unique('categorias', 'nombre')->ignore($categoria?->id_categoria, 'id_categoria'),
            ],
            'activa' => ['sometimes', 'boolean'],
        ]) + ['activa' => $request->boolean('activa')];
    }

    private function ensureParentIsRoot(?int $parentId): void
    {
        if ($parentId && Categoria::whereKey($parentId)->whereNotNull('parent_id')->exists()) {
            throw ValidationException::withMessages([
                'parent_id' => 'Las subcategorías solo pueden depender de una categoría principal.',
            ]);
        }
    }
}

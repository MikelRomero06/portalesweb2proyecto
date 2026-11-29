<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AdminProductoController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Products', [
            'products' => Producto::with('categoria')->orderBy('nombre')->paginate(15),
            'categories' => Categoria::where('activa', true)->orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $image = $data['imagen'] ?? null;
        unset($data['imagen']);

        if ($image) {
            $data['imagen_url'] = Storage::disk('public')->putFile('menu', $image);
        }

        Producto::create($data);

        return back()->with('success', 'Producto creado.');
    }

    public function update(Request $request, Producto $producto): RedirectResponse
    {
        $data = $this->validatedData($request, $producto);
        $image = $data['imagen'] ?? null;
        unset($data['imagen']);

        if ($image) {
            $oldImage = $producto->getRawOriginal('imagen_url');
            if ($oldImage && ! Str::startsWith($oldImage, ['http://', 'https://'])) {
                Storage::disk('public')->delete(str_replace('storage/', '', $oldImage));
            }
            $data['imagen_url'] = Storage::disk('public')->putFile('menu', $image);
        }

        $producto->update($data);

        return back()->with('success', 'Producto actualizado.');
    }

    public function destroy(Producto $producto): RedirectResponse
    {
        if ($producto->detallePedidos()->exists() || $producto->carritoItems()->exists() || $producto->resenas()->exists()) {
            throw ValidationException::withMessages([
                'producto' => 'No se puede eliminar un producto incluido en un carrito o pedido.',
            ]);
        }

        $imagePath = $producto->getRawOriginal('imagen_url');
        $producto->delete();

        if ($imagePath && ! Str::startsWith($imagePath, ['http://', 'https://'])) {
            Storage::disk('public')->delete(str_replace('storage/', '', $imagePath));
        }

        return back()->with('success', 'Producto eliminado.');
    }

    private function validatedData(Request $request, ?Producto $producto = null): array
    {
        $categoryId = $request->input('id_categoria');

        return $request->validate([
            'id_categoria' => ['required', 'integer', 'exists:categorias,id_categoria'],
            'nombre' => [
                'required',
                'string',
                'max:100',
                Rule::unique('productos', 'nombre')
                    ->where('id_categoria', $categoryId)
                    ->ignore($producto?->id_producto, 'id_producto'),
            ],
            'descripcion' => ['nullable', 'string'],
            'precio' => ['required', 'numeric', 'min:0.01'],
            'disponible' => ['sometimes', 'boolean'],
            'es_personalizable' => ['sometimes', 'boolean'],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]) + [
            'disponible' => $request->boolean('disponible'),
            'es_personalizable' => $request->boolean('es_personalizable'),
        ];
    }
}

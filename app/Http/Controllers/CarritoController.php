<?php

namespace App\Http\Controllers;

use App\Models\CarritoItem;
use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use JsonException;

class CarritoController extends Controller
{
    public function index(): Response
    {
        $items = Auth::user()->carritoItems()->with('producto.categoria')->get();

        return Inertia::render('Cart/Index', [
            'items' => $items,
            'subtotal' => $items->sum(fn ($item) => (float) $item->producto->precio * $item->cantidad),
        ]);
    }

    /**
     * @throws JsonException
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_producto' => ['required', 'integer', 'exists:productos,id_producto'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:99'],
            'personalizacion' => ['nullable', 'array'],
            'personalizacion.sabor' => ['nullable', 'string', 'max:50'],
            'personalizacion.tamano' => ['nullable', 'string', 'max:30'],
            'personalizacion.mensaje_pastel' => ['nullable', 'string', 'max:100'],
            'personalizacion.detalles_especiales' => ['nullable', 'string', 'max:2000'],
        ]);

        $product = Producto::where('disponible', true)->findOrFail($data['id_producto']);
        $customization = $data['personalizacion'] ?? [];

        if (! $product->es_personalizable && array_filter($customization)) {
            throw ValidationException::withMessages([
                'personalizacion' => 'Este producto no admite personalización.',
            ]);
        }

        $serializedCustomization = $customization
            ? json_encode($customization, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
            : null;

        $item = CarritoItem::where('id_usuario', Auth::id())
            ->where('id_producto', $product->id_producto)
            ->where('personalizacion', $serializedCustomization)
            ->first();

        if ($item) {
            $item->increment('cantidad', $data['cantidad']);
        } else {
            CarritoItem::create([
                'id_usuario' => Auth::id(),
                'id_producto' => $product->id_producto,
                'cantidad' => $data['cantidad'],
                'personalizacion' => $serializedCustomization,
            ]);
        }

        return redirect()->route('cart.index')->with('success', 'Producto agregado al carrito.');
    }

    public function update(Request $request, CarritoItem $item): RedirectResponse
    {
        $this->authorizeItem($item);

        $data = $request->validate([
            'cantidad' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $item->update($data);

        return back()->with('success', 'Carrito actualizado.');
    }

    public function destroy(CarritoItem $item): RedirectResponse
    {
        $this->authorizeItem($item);
        $item->delete();

        return back()->with('success', 'Producto eliminado del carrito.');
    }

    private function authorizeItem(CarritoItem $item): void
    {
        abort_unless((int) $item->id_usuario === (int) Auth::id(), 404);
    }
}

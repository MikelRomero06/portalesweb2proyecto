<?php

namespace App\Http\Controllers;

use App\Models\DetallePedido;
use App\Models\Pedido;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use JsonException;

class PedidoController extends Controller
{
    public function checkout(): Response|RedirectResponse
    {
        $items = Auth::user()->carritoItems()->with('producto')->get();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Agrega productos antes de finalizar tu pedido.');
        }

        return Inertia::render('Checkout/Index', [
            'items' => $items,
            'subtotal' => $items->sum(fn ($item) => (float) $item->producto->precio * $item->cantidad),
            'address' => Auth::user()->direccion,
        ]);
    }

    /**
     * @throws JsonException
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tipo_entrega' => ['required', 'in:domicilio,recoger'],
            'metodo_pago' => ['required', 'in:transferencia,efectivo'],
            'direccion_entrega' => ['nullable', 'required_if:tipo_entrega,domicilio', 'string', 'max:255'],
            'fecha_entrega' => ['required', 'date', 'after_or_equal:today'],
        ]);

        $order = DB::transaction(function () use ($data) {
            $user = Auth::user();
            $items = $user->carritoItems()->with('producto')->lockForUpdate()->get();

            if ($items->isEmpty()) {
                return null;
            }

            $availableItems = $items->filter(fn ($item) => $item->producto?->disponible);
            abort_if($availableItems->count() !== $items->count(), 422, 'Un producto del carrito ya no está disponible.');

            $subtotal = $items->sum(fn ($item) => (float) $item->producto->precio * $item->cantidad);
            $shippingCost = $data['tipo_entrega'] === 'domicilio' ? 40.0 : 0.0;
            $order = Pedido::create([
                'id_usuario' => $user->id_usuario,
                'tipo_entrega' => $data['tipo_entrega'],
                'metodo_pago' => $data['metodo_pago'],
                'direccion_entrega' => $data['tipo_entrega'] === 'recoger'
                    ? 'Recoger en el negocio'
                    : $data['direccion_entrega'],
                'costo_envio' => $shippingCost,
                'fecha_pedido' => now(),
                'fecha_entrega' => $data['fecha_entrega'],
                'estado' => 'pendiente',
                'total' => round($subtotal + $shippingCost, 2),
            ]);

            foreach ($items as $item) {
                $product = $item->producto;
                $personalization = $item->personalizacion
                    ? json_decode($item->personalizacion, true, 512, JSON_THROW_ON_ERROR)
                    : [];
                $unitPrice = (float) $product->precio;

                DetallePedido::create([
                    'id_pedido' => $order->id_pedido,
                    'id_producto' => $product->id_producto,
                    'cantidad' => $item->cantidad,
                    'precio_unitario' => $unitPrice,
                    'subtotal' => round($unitPrice * $item->cantidad, 2),
                    'sabor' => $personalization['sabor'] ?? null,
                    'tamano' => $personalization['tamano'] ?? null,
                    'mensaje_pastel' => $personalization['mensaje_pastel'] ?? null,
                    'detalles_especiales' => $personalization['detalles_especiales'] ?? null,
                ]);
            }

            $user->carritoItems()->delete();

            return $order;
        });

        if (! $order) {
            return redirect()->route('cart.index')->with('error', 'Tu carrito está vacío.');
        }

        return redirect()
            ->route('orders.show', $order->id_pedido)
            ->with('success', 'Tu pedido fue creado correctamente.');
    }

    public function index(): Response
    {
        return Inertia::render('Orders/Index', [
            'orders' => Auth::user()->pedidos()->withCount('detalles')->latest('fecha_pedido')->paginate(10),
        ]);
    }

    public function show(Pedido $pedido): Response
    {
        abort_unless($pedido->id_usuario === Auth::id(), 404);

        return Inertia::render('Orders/Show', [
            'order' => $pedido->load('detalles.producto'),
        ]);
    }
}

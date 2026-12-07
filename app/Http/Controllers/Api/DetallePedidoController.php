<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DetallePedido;
use App\Models\Pedido;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DetallePedidoController extends Controller
{
    public function index()
    {
        return response()->json(DetallePedido::with(['pedido', 'producto'])->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'id_pedido' => 'required|exists:pedidos,id_pedido',
            'id_producto' => 'required|exists:productos,id_producto',
            'cantidad' => 'required|integer|min:1',
            'sabor' => 'nullable|string|max:50',
            'tamano' => 'nullable|string|max:30',
            'mensaje_pastel' => 'nullable|string|max:100',
            'detalles_especiales' => 'nullable|string',
        ]);

        $detalle = DB::transaction(function () use ($data) {
            $producto = Producto::findOrFail($data['id_producto']);
            $data['precio_unitario'] = $producto->precio;
            $data['subtotal'] = $producto->precio * $data['cantidad'];
            $detalle = DetallePedido::create($data);
            $this->actualizarTotalPedido($detalle->id_pedido);

            return $detalle;
        });

        return response()->json($detalle->load('producto'), 201);
    }

    public function show($id)
    {
        return response()->json(DetallePedido::with(['pedido', 'producto'])->findOrFail($id));
    }

    public function update(Request $request, $id)
    {
        $detalle = DetallePedido::findOrFail($id);

        $data = $request->validate([
            'cantidad' => 'sometimes|integer|min:1',
            'sabor' => 'nullable|string|max:50',
            'tamano' => 'nullable|string|max:30',
            'mensaje_pastel' => 'nullable|string|max:100',
            'detalles_especiales' => 'nullable|string',
        ]);

        DB::transaction(function () use ($detalle, $data) {
            $detalle->update($data);
            $detalle->update([
                'subtotal' => $detalle->precio_unitario * $detalle->cantidad,
            ]);
            $this->actualizarTotalPedido($detalle->id_pedido);
        });

        return response()->json($detalle->load('producto'));
    }

    public function destroy($id)
    {
        $detalle = DetallePedido::findOrFail($id);
        $pedidoId = $detalle->id_pedido;
        DB::transaction(function () use ($detalle, $pedidoId) {
            $detalle->delete();
            $this->actualizarTotalPedido($pedidoId);
        });

        return response()->json(['message' => 'Detalle eliminado']);
    }

    private function actualizarTotalPedido(int $pedidoId): void
    {
        $pedido = Pedido::findOrFail($pedidoId);
        $subtotal = (float) DetallePedido::where('id_pedido', $pedidoId)->sum('subtotal');

        $pedido->update([
            'total' => round($subtotal + (float) $pedido->costo_envio, 2),
        ]);
    }
}

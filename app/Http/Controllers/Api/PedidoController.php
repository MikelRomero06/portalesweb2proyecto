<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\AuthorizesApiOwnership;
use App\Http\Controllers\Controller;
use App\Models\DetallePedido;
use App\Models\Pedido;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PedidoController extends Controller
{
    use AuthorizesApiOwnership;

    public function index(Request $request)
    {
        $filters = $request->validate([
            'id_usuario' => ['sometimes', 'integer', 'exists:usuarios,id_usuario'],
            'estado' => ['sometimes', 'in:pendiente,en_preparacion,listo,entregado,cancelado'],
        ]);
        $query = Pedido::with(['usuario', 'detalles.producto']);

        if (! $this->isAdministrator()) {
            $query->where('id_usuario', $request->user()->getAuthIdentifier());
        }
        if (isset($filters['id_usuario'])) {
            $this->authorizeOwnerOrAdministrator($filters['id_usuario']);
            $query->where('id_usuario', $filters['id_usuario']);
        }

        if (isset($filters['estado'])) {
            $query->where('estado', $filters['estado']);
        }

        return response()->json($query->orderByDesc('fecha_pedido')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'id_usuario' => ['sometimes', 'integer', 'exists:usuarios,id_usuario'],
            'tipo_entrega' => ['required', 'in:domicilio,recoger'],
            'metodo_pago' => ['required', 'in:transferencia,efectivo'],
            'direccion_entrega' => ['nullable', 'required_if:tipo_entrega,domicilio', 'string', 'max:255'],
            'fecha_entrega' => ['required', 'date', 'after_or_equal:today'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_producto' => ['required', 'integer', 'exists:productos,id_producto'],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.sabor' => ['nullable', 'string', 'max:50'],
            'items.*.tamano' => ['nullable', 'string', 'max:30'],
            'items.*.mensaje_pastel' => ['nullable', 'string', 'max:100'],
            'items.*.detalles_especiales' => ['nullable', 'string', 'max:2000'],
        ]);
        if (isset($data['id_usuario'])) {
            abort_unless(
                (string) $data['id_usuario'] === (string) $request->user()->getAuthIdentifier(),
                404
            );
        }

        return DB::transaction(function () use ($data, $request) {
            $subtotalPedido = 0;
            $lineas = [];

            foreach ($data['items'] as $item) {
                $producto = Producto::visibleInCatalog()
                    ->findOrFail($item['id_producto']);
                if (! $producto->es_personalizable && array_filter([
                    $item['sabor'] ?? null,
                    $item['tamano'] ?? null,
                    $item['mensaje_pastel'] ?? null,
                    $item['detalles_especiales'] ?? null,
                ])) {
                    abort(422, 'Un producto del pedido no admite personalización.');
                }
                $precioUnitario = (float) $producto->precio;
                $subtotal = round($precioUnitario * $item['cantidad'], 2);
                $subtotalPedido += $subtotal;

                $lineas[] = [
                    'id_producto' => $producto->id_producto,
                    'cantidad' => $item['cantidad'],
                    'precio_unitario' => $precioUnitario,
                    'subtotal' => $subtotal,
                    'sabor' => $item['sabor'] ?? null,
                    'tamano' => $item['tamano'] ?? null,
                    'mensaje_pastel' => $item['mensaje_pastel'] ?? null,
                    'detalles_especiales' => $item['detalles_especiales'] ?? null,
                ];
            }

            $costoEnvio = $data['tipo_entrega'] === 'domicilio' ? 40.0 : 0.0;
            $pedido = Pedido::create([
                'id_usuario' => $request->user()->getAuthIdentifier(),
                'tipo_entrega' => $data['tipo_entrega'],
                'metodo_pago' => $data['metodo_pago'],
                'direccion_entrega' => $data['tipo_entrega'] === 'recoger'
                    ? 'Recoger en el negocio'
                    : $data['direccion_entrega'],
                'costo_envio' => $costoEnvio,
                'fecha_pedido' => now(),
                'fecha_entrega' => $data['fecha_entrega'],
                'estado' => 'pendiente',
                'total' => round($subtotalPedido + $costoEnvio, 2),
            ]);

            foreach ($lineas as $linea) {
                $linea['id_pedido'] = $pedido->id_pedido;
                DetallePedido::create($linea);
            }

            return response()->json($pedido->load('detalles.producto'), 201);
        });
    }

    public function show($id)
    {
        $pedido = Pedido::with(['usuario', 'detalles.producto'])->findOrFail($id);
        $this->authorizeOwnerOrAdministrator($pedido->id_usuario);

        return response()->json($pedido);
    }

    public function update(Request $request, $id)
    {
        $pedido = Pedido::findOrFail($id);

        $data = $request->validate([
            'estado' => 'required|in:pendiente,en_preparacion,listo,entregado,cancelado',
            'direccion_entrega' => 'nullable|string|max:255',
            'fecha_entrega' => 'sometimes|date',
        ]);

        $pedido->update($data);

        return response()->json($pedido->load('detalles.producto'));
    }

    public function destroy($id)
    {
        Pedido::findOrFail($id)->delete();

        return response()->json(['message' => 'Pedido eliminado']);
    }

    public function reportes(Request $request)
    {
        $filters = $request->validate([
            'desde' => 'sometimes|date',
            'hasta' => 'sometimes|date|after_or_equal:desde',
        ]);

        $aplicarFiltros = function ($query) use ($filters) {
            $query->where('estado', '!=', 'cancelado');

            if (isset($filters['desde'])) {
                $query->whereDate('fecha_pedido', '>=', $filters['desde']);
            }

            if (isset($filters['hasta'])) {
                $query->whereDate('fecha_pedido', '<=', $filters['hasta']);
            }
        };

        $ventasQuery = Pedido::query();
        $aplicarFiltros($ventasQuery);
        $totalVentas = $ventasQuery->sum('total');

        $masVendidosQuery = DetallePedido::select(
            'id_producto',
            DB::raw('SUM(cantidad) as total_unidades'),
            DB::raw('SUM(subtotal) as total_ingresos')
        )
            ->with('producto')
            ->whereHas('pedido', $aplicarFiltros)
            ->groupBy('id_producto')
            ->orderByDesc('total_unidades')
            ->take(5);

        $masVendidos = $masVendidosQuery->get();

        $pedidosPendientes = Pedido::where('estado', 'pendiente')->count();

        return response()->json([
            'total_ventas' => (float) $totalVentas,
            'pedidos_pendientes' => $pedidosPendientes,
            'productos_mas_vendidos' => $masVendidos,
        ]);
    }
}

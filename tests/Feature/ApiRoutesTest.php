<?php

namespace Tests\Feature;

use App\Models\CarritoItem;
use App\Models\Categoria;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Resena;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApiRoutesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed();
    }

    public function test_public_catalog_and_reviews_routes_return_only_public_data(): void
    {
        $product = Producto::where('nombre', 'Chocolate clásico')->firstOrFail();
        $category = Categoria::where('nombre', 'Cookies')->firstOrFail();
        $customer = Usuario::where('correo', 'sofia.cliente@correo.com')->firstOrFail();
        $review = Resena::create([
            'id_usuario' => $customer->id_usuario,
            'id_producto' => $product->id_producto,
            'calificacion' => 5,
            'comentario' => 'Excelente',
            'fecha' => now(),
        ]);

        $this->get('/api/menu')->assertOk();
        $this->getJson('/api/categorias')->assertOk();
        $this->getJson('/api/categorias/'.$category->id_categoria)->assertOk();
        $this->getJson('/api/productos')->assertOk();
        $this->getJson('/api/productos/'.$product->id_producto)
            ->assertOk()
            ->assertJsonMissingPath('resenas.0.usuario.correo')
            ->assertJsonMissingPath('resenas.0.usuario.telefono')
            ->assertJsonMissingPath('resenas.0.usuario.direccion');
        $this->getJson('/api/resenas?id_producto='.$product->id_producto)
            ->assertOk()
            ->assertJsonMissingPath('0.usuario.correo');
        $this->getJson('/api/resenas/'.$review->id_resena)
            ->assertOk()
            ->assertJsonMissingPath('usuario.correo');

        $this->get('/api/usuarios')->assertUnauthorized();
        $this->post('/api/productos', [])->assertUnauthorized();
    }

    public function test_public_read_routes_are_accessible_without_a_token_and_with_both_roles(): void
    {
        $clientToken = $this->apiToken('sofia.cliente@correo.com', 'Cliente1234*');
        $adminToken = $this->apiToken('admin@enchantebakery.com', 'Admin1234*');
        $publicRoutes = [
            '/api/menu',
            '/api/categorias',
            '/api/categorias/'.Categoria::where('nombre', 'Cookies')->value('id_categoria'),
            '/api/productos',
            '/api/productos/'.Producto::where('nombre', 'Chocolate clásico')->value('id_producto'),
            '/api/resenas',
        ];

        foreach ($publicRoutes as $route) {
            $this->getJson($route)->assertOk();
            $this->app['auth']->forgetGuards();
            $this->withToken($clientToken)->getJson($route)->assertOk();
            $this->app['auth']->forgetGuards();
            $this->withToken($adminToken)->getJson($route)->assertOk();
            $this->app['auth']->forgetGuards();
        }
    }

    public function test_api_authentication_role_checks_and_token_revocation_work(): void
    {
        $this->postJson('/api/auth/login', [
            'correo' => 'sofia.cliente@correo.com',
            'password' => 'incorrect',
        ])->assertUnauthorized();

        $clientToken = $this->apiToken('sofia.cliente@correo.com', 'Cliente1234*');
        $this->withToken($clientToken)->get('/api/roles')->assertForbidden();
        $this->withToken($clientToken)->get('/api/pedidos/reportes')->assertForbidden();
        $this->withToken($clientToken)->postJson('/api/categorias', [
            'nombre' => 'No autorizado',
        ])->assertForbidden();

        $this->withToken($clientToken)->postJson('/api/auth/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_customer_cannot_call_any_administrator_api_route(): void
    {
        $clientToken = $this->apiToken('sofia.cliente@correo.com', 'Cliente1234*');
        $adminRoutes = [
            ['GET', '/api/roles'],
            ['POST', '/api/roles', ['nombre' => 'prohibido']],
            ['GET', '/api/roles/1'],
            ['PUT', '/api/roles/1', ['nombre' => 'prohibido']],
            ['DELETE', '/api/roles/1'],
            ['GET', '/api/usuarios'],
            ['POST', '/api/usuarios', []],
            ['GET', '/api/usuarios/1'],
            ['PUT', '/api/usuarios/1', []],
            ['DELETE', '/api/usuarios/1'],
            ['POST', '/api/categorias', []],
            ['PUT', '/api/categorias/1', []],
            ['DELETE', '/api/categorias/1'],
            ['POST', '/api/productos', []],
            ['PUT', '/api/productos/1', []],
            ['DELETE', '/api/productos/1'],
            ['POST', '/api/productos/1/imagen', []],
            ['GET', '/api/pedidos/reportes'],
            ['PUT', '/api/pedidos/1', []],
            ['DELETE', '/api/pedidos/1'],
            ['GET', '/api/detalle-pedido'],
            ['POST', '/api/detalle-pedido', []],
            ['GET', '/api/detalle-pedido/1'],
            ['PUT', '/api/detalle-pedido/1', []],
            ['DELETE', '/api/detalle-pedido/1'],
        ];

        foreach ($adminRoutes as $route) {
            $response = $this->withToken($clientToken)->json(
                $route[0],
                $route[1],
                $route[2] ?? []
            );
            $response->assertForbidden();
            $this->app['auth']->forgetGuards();
        }
    }

    public function test_admin_can_complete_role_user_category_and_product_crud_routes(): void
    {
        $adminToken = $this->apiToken('admin@enchantebakery.com', 'Admin1234*');

        $this->withToken($adminToken)->getJson('/api/roles')->assertOk();
        $roleId = $this->withToken($adminToken)->postJson('/api/roles', [
            'nombre' => 'temporal',
        ])->assertCreated()->json('id_rol');
        $this->withToken($adminToken)->getJson('/api/roles/'.$roleId)->assertOk();
        $this->withToken($adminToken)->putJson('/api/roles/'.$roleId, [
            'nombre' => 'temporal-editado',
        ])->assertOk();
        $this->withToken($adminToken)->deleteJson('/api/roles/'.$roleId)->assertOk();

        $clientRole = Rol::where('nombre', 'cliente')->firstOrFail();
        $userId = $this->withToken($adminToken)->postJson('/api/usuarios', [
            'id_rol' => $clientRole->id_rol,
            'nombre' => 'Usuario de API',
            'correo' => 'api-user@example.test',
            'contrasena' => 'Clave1234',
        ])->assertCreated()->json('id_usuario');
        $this->withToken($adminToken)->getJson('/api/usuarios')->assertOk();
        $this->withToken($adminToken)->getJson('/api/usuarios/'.$userId)->assertOk();
        $this->withToken($adminToken)->putJson('/api/usuarios/'.$userId, [
            'nombre' => 'Usuario actualizado',
        ])->assertOk();
        $this->withToken($adminToken)->deleteJson('/api/usuarios/'.$userId)->assertOk();

        $categoryId = $this->withToken($adminToken)->postJson('/api/categorias', [
            'nombre' => 'Categoría API',
        ])->assertCreated()->json('id_categoria');
        $this->withToken($adminToken)->putJson('/api/categorias/'.$categoryId, [
            'nombre' => 'Categoría API editada',
        ])->assertOk();
        $this->withToken($adminToken)->deleteJson('/api/categorias/'.$categoryId)->assertOk();

        $existingCategory = Categoria::where('nombre', 'Chocolate')->firstOrFail();
        $productId = $this->withToken($adminToken)->postJson('/api/productos', [
            'id_categoria' => $existingCategory->id_categoria,
            'nombre' => 'Producto API',
            'precio' => 12.50,
        ])->assertCreated()->json('id_producto');
        $this->withToken($adminToken)->putJson('/api/productos/'.$productId, [
            'precio' => 15,
        ])->assertOk();
        $this->withToken($adminToken)->deleteJson('/api/productos/'.$productId)->assertOk();
    }

    public function test_customer_routes_are_scoped_and_admin_can_manage_orders_and_details(): void
    {
        $customer = Usuario::where('correo', 'sofia.cliente@correo.com')->firstOrFail();
        $otherCustomer = Usuario::where('correo', 'carlos.cliente@correo.com')->firstOrFail();
        $clientToken = $this->apiToken($customer->correo, 'Cliente1234*');
        $otherToken = $this->apiToken($otherCustomer->correo, 'Cliente1234*');
        $adminToken = $this->apiToken('admin@enchantebakery.com', 'Admin1234*');
        $product = Producto::where('nombre', 'Chocolate clásico')->firstOrFail();
        $unitPrice = (float) $product->precio;

        $cartItemId = $this->withToken($clientToken)->postJson('/api/carrito-items', [
            'id_producto' => $product->id_producto,
            'cantidad' => 1,
        ])->assertCreated()->json('id_item');
        $this->withToken($clientToken)->getJson('/api/carrito-items')->assertOk();
        $this->withToken($clientToken)->getJson('/api/carrito-items/'.$cartItemId)->assertOk();
        $this->withToken($clientToken)->putJson('/api/carrito-items/'.$cartItemId, [
            'cantidad' => 2,
        ])->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)->getJson('/api/carrito-items/'.$cartItemId)->assertNotFound();
        $this->app['auth']->forgetGuards();
        $this->withToken($clientToken)->deleteJson('/api/carrito-items/'.$cartItemId)->assertOk();

        $orderId = $this->withToken($clientToken)->postJson('/api/pedidos', [
            'tipo_entrega' => 'domicilio',
            'metodo_pago' => 'transferencia',
            'direccion_entrega' => 'Calle de prueba 10',
            'fecha_entrega' => now()->addDay()->toDateString(),
            'items' => [[
                'id_producto' => $product->id_producto,
                'cantidad' => 2,
            ]],
        ])
            ->assertCreated()
            ->assertJsonPath('tipo_entrega', 'domicilio')
            ->assertJsonPath('metodo_pago', 'transferencia')
            ->assertJsonPath('direccion_entrega', 'Calle de prueba 10')
            ->assertJsonPath('costo_envio', '40.00')
            ->assertJsonPath('total', number_format(2 * $unitPrice + 40, 2, '.', ''))
            ->assertJsonPath('detalles.0.cantidad', 2)
            ->assertJsonPath('detalles.0.precio_unitario', number_format($unitPrice, 2, '.', ''))
            ->assertJsonPath('detalles.0.subtotal', number_format(2 * $unitPrice, 2, '.', ''))
            ->json('id_pedido');
        $this->withToken($clientToken)->getJson('/api/pedidos')
            ->assertOk()
            ->assertJsonPath('0.detalles.0.cantidad', 2);
        $this->withToken($clientToken)->getJson('/api/pedidos/'.$orderId)
            ->assertOk()
            ->assertJsonPath('detalles.0.precio_unitario', number_format($unitPrice, 2, '.', ''));
        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)->getJson('/api/pedidos/'.$orderId)->assertNotFound();

        $this->app['auth']->forgetGuards();
        $reviewId = $this->withToken($clientToken)->postJson('/api/resenas', [
            'id_producto' => $product->id_producto,
            'calificacion' => 5,
            'comentario' => 'Prueba API',
        ])->assertCreated()->json('id_resena');
        $this->withToken($clientToken)->putJson('/api/resenas/'.$reviewId, [
            'comentario' => 'Reseña editada',
        ])->assertOk();
        $this->withToken($clientToken)->deleteJson('/api/resenas/'.$reviewId)->assertOk();

        $this->app['auth']->forgetGuards();
        $detailId = $this->withToken($adminToken)->postJson('/api/detalle-pedido', [
            'id_pedido' => $orderId,
            'id_producto' => $product->id_producto,
            'cantidad' => 1,
        ])->assertCreated()->json('id_detalle');
        $this->assertDatabaseHas('pedidos', [
            'id_pedido' => $orderId,
            'total' => number_format(3 * $unitPrice + 40, 2, '.', ''),
        ]);
        $this->withToken($adminToken)->getJson('/api/detalle-pedido')->assertOk();
        $this->withToken($adminToken)->getJson('/api/detalle-pedido/'.$detailId)->assertOk();
        $this->withToken($adminToken)->putJson('/api/detalle-pedido/'.$detailId, [
            'cantidad' => 3,
        ])->assertOk();
        $this->assertDatabaseHas('pedidos', [
            'id_pedido' => $orderId,
            'total' => number_format(5 * $unitPrice + 40, 2, '.', ''),
        ]);
        $this->withToken($adminToken)->deleteJson('/api/detalle-pedido/'.$detailId)->assertOk();
        $this->assertDatabaseHas('pedidos', [
            'id_pedido' => $orderId,
            'total' => number_format(2 * $unitPrice + 40, 2, '.', ''),
        ]);

        $this->withToken($adminToken)->getJson('/api/pedidos/reportes')->assertOk();
        $this->withToken($adminToken)->putJson('/api/pedidos/'.$orderId, [
            'estado' => 'en_preparacion',
        ])->assertOk();
        $this->withToken($adminToken)->deleteJson('/api/pedidos/'.$orderId)->assertOk();
    }

    public function test_api_pickup_orders_have_no_address_or_shipping_charge(): void
    {
        $customer = Usuario::where('correo', 'sofia.cliente@correo.com')->firstOrFail();
        $product = Producto::where('nombre', 'Chocolate clásico')->firstOrFail();
        $clientToken = $this->apiToken($customer->correo, 'Cliente1234*');

        $this->withToken($clientToken)->postJson('/api/pedidos', [
            'tipo_entrega' => 'express',
            'metodo_pago' => 'tarjeta',
            'direccion_entrega' => 'Calle de prueba 10',
            'fecha_entrega' => now()->addDay()->toDateString(),
            'items' => [[
                'id_producto' => $product->id_producto,
                'cantidad' => 1,
            ]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['tipo_entrega', 'metodo_pago']);

        $this->withToken($clientToken)->postJson('/api/pedidos', [
            'tipo_entrega' => 'domicilio',
            'metodo_pago' => 'transferencia',
            'fecha_entrega' => now()->addDay()->toDateString(),
            'items' => [[
                'id_producto' => $product->id_producto,
                'cantidad' => 1,
            ]],
        ])->assertUnprocessable()->assertJsonValidationErrors('direccion_entrega');

        $this->withToken($clientToken)->postJson('/api/pedidos', [
            'tipo_entrega' => 'recoger',
            'metodo_pago' => 'efectivo',
            'fecha_entrega' => now()->addDay()->toDateString(),
            'items' => [[
                'id_producto' => $product->id_producto,
                'cantidad' => 1,
            ]],
        ])
            ->assertCreated()
            ->assertJsonPath('tipo_entrega', 'recoger')
            ->assertJsonPath('metodo_pago', 'efectivo')
            ->assertJsonPath('direccion_entrega', 'Recoger en el negocio')
            ->assertJsonPath('costo_envio', '0.00')
            ->assertJsonPath('total', $product->precio);
    }

    public function test_referenced_records_return_conflict_instead_of_database_errors(): void
    {
        $adminToken = $this->apiToken('admin@enchantebakery.com', 'Admin1234*');
        $product = Producto::where('nombre', 'Chocolate clásico')->firstOrFail();
        $category = $product->categoria;
        $role = Rol::where('nombre', 'cliente')->firstOrFail();
        $customer = Usuario::where('correo', 'sofia.cliente@correo.com')->firstOrFail();
        CarritoItem::create([
            'id_usuario' => $customer->id_usuario,
            'id_producto' => $product->id_producto,
            'cantidad' => 1,
        ]);

        $this->withToken($adminToken)->deleteJson('/api/categorias/'.$category->id_categoria)
            ->assertConflict();
        $this->withToken($adminToken)->deleteJson('/api/productos/'.$product->id_producto)
            ->assertConflict();
        $this->withToken($adminToken)->deleteJson('/api/roles/'.$role->id_rol)
            ->assertConflict();

        Pedido::create([
            'id_usuario' => $customer->id_usuario,
            'direccion_entrega' => 'Dirección',
            'fecha_pedido' => now(),
            'fecha_entrega' => now()->addDay(),
            'estado' => 'pendiente',
            'total' => 0,
        ]);
        $this->withToken($adminToken)->deleteJson('/api/usuarios/'.$customer->id_usuario)
            ->assertConflict();
    }

    private function apiToken(string $email, string $password): string
    {
        return $this->postJson('/api/auth/login', [
            'correo' => $email,
            'password' => $password,
            'device_name' => 'feature-test',
        ])->assertOk()->json('token');
    }
}

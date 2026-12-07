<?php

namespace Tests\Feature;

use App\Models\CarritoItem;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Resena;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WebStoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->app['config']->set('inertia.testing.ensure_pages_exist', false);
        Storage::fake('public');
        $this->seed();
    }

    public function test_home_and_menu_render_inertia_pages_with_catalog_props(): void
    {
        $this->get('/login')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
        $this->get('/registro')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Auth/Register'));

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Home/Index')
                ->has('categories', 2)
                ->has('featuredProducts', 8)
                ->where('auth.user', null));

        $this->get('/nosotros')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Nosotros'));

        $this->get('/menu?buscar=Oreo')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Menu/Index')
                ->has('products.data', 2)
                ->where('filters.buscar', 'Oreo'));

        $product = Producto::where('nombre', 'Chocolate clásico')->firstOrFail();
        $customer = Usuario::where('correo', 'sofia.cliente@correo.com')->firstOrFail();
        Resena::create([
            'id_usuario' => $customer->id_usuario,
            'id_producto' => $product->id_producto,
            'calificacion' => 5,
            'comentario' => 'Reseña pública',
            'fecha' => now(),
        ]);
        $this->get(route('menu.show', $product->id_producto))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Menu/Show')
                ->where('product.id_producto', $product->id_producto)
                ->has('product.resenas', 1)
                ->missing('product.resenas.0.usuario.correo'));
    }

    public function test_customer_can_authenticate_using_the_business_user_table(): void
    {
        $customer = Usuario::where('correo', 'sofia.cliente@correo.com')->firstOrFail();

        $this->post('/login', [
            'correo' => $customer->correo,
            'password' => 'ContraseñaIncorrecta123',
        ])->assertSessionHasErrors('correo');

        $this->assertGuest();

        $this->post('/login', [
            'correo' => $customer->correo,
            'password' => 'Cliente1234*',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($customer);
        $this->get('/perfil')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile/Show')
                ->where('user.correo', $customer->correo));
    }

    public function test_customer_can_add_personalized_product_and_checkout(): void
    {
        $customer = Usuario::where('correo', 'sofia.cliente@correo.com')->firstOrFail();
        $cakepop = Producto::where('nombre', 'Vainilla')->where('es_personalizable', true)->firstOrFail();
        $this->actingAs($customer);

        $this->post('/carrito', [
            'id_producto' => $cakepop->id_producto,
            'cantidad' => 2,
            'personalizacion' => [
                'sabor' => 'Vainilla',
                'detalles_especiales' => 'Diseño floral',
            ],
        ])->assertRedirect(route('cart.index'));

        $cartItem = CarritoItem::where('id_usuario', $customer->id_usuario)->firstOrFail();
        $this->assertStringContainsString('Diseño floral', $cartItem->personalizacion);

        $this->get('/carrito')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Cart/Index')
                ->has('items', 1)
                ->where('cartCount', 2));

        $this->get('/checkout')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Checkout/Index')
                ->has('items', 1)
                ->where('subtotal', 70));

        $this->post('/checkout', [
            'tipo_entrega' => 'domicilio',
            'metodo_pago' => 'transferencia',
            'direccion_entrega' => 'Calle de prueba 10',
            'fecha_entrega' => now()->addDay()->toDateString(),
        ])->assertRedirect(route('orders.show', 1));

        $this->assertDatabaseHas('pedidos', [
            'id_usuario' => $customer->id_usuario,
            'tipo_entrega' => 'domicilio',
            'metodo_pago' => 'transferencia',
            'direccion_entrega' => 'Calle de prueba 10',
            'costo_envio' => 40,
            'total' => 110,
            'estado' => 'pendiente',
        ]);
        $this->assertDatabaseHas('detalle_pedido', [
            'id_producto' => $cakepop->id_producto,
            'sabor' => 'Vainilla',
            'detalles_especiales' => 'Diseño floral',
        ]);
        $this->assertDatabaseCount('carrito_items', 0);

        $this->get(route('orders.show', 1))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Orders/Show')
                ->where('order.total', '110.00')
                ->where('order.tipo_entrega', 'domicilio')
                ->where('order.costo_envio', '40.00'));
        $this->get('/pedidos')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Orders/Index')
                ->has('orders.data', 1)
                ->where('orders.data.0.tipo_entrega', 'domicilio')
                ->where('orders.data.0.costo_envio', '40.00'));
    }

    public function test_customer_can_place_a_pickup_order_without_an_address_or_shipping_cost(): void
    {
        $customer = Usuario::where('correo', 'sofia.cliente@correo.com')->firstOrFail();
        $product = Producto::where('nombre', 'Chocolate clásico')->firstOrFail();
        CarritoItem::create([
            'id_usuario' => $customer->id_usuario,
            'id_producto' => $product->id_producto,
            'cantidad' => 1,
        ]);
        $this->actingAs($customer);

        $this->post('/checkout', [
            'tipo_entrega' => 'recoger',
            'metodo_pago' => 'efectivo',
            'direccion_entrega' => null,
            'fecha_entrega' => now()->addDay()->toDateString(),
        ])->assertRedirect(route('orders.show', 1));

        $this->assertDatabaseHas('pedidos', [
            'id_usuario' => $customer->id_usuario,
            'tipo_entrega' => 'recoger',
            'metodo_pago' => 'efectivo',
            'direccion_entrega' => 'Recoger en el negocio',
            'costo_envio' => 0,
            'total' => $product->precio,
        ]);
    }

    public function test_checkout_requires_valid_delivery_payment_address_and_date(): void
    {
        $customer = Usuario::where('correo', 'sofia.cliente@correo.com')->firstOrFail();
        $this->actingAs($customer);

        $this->post('/checkout', [
            'tipo_entrega' => 'domicilio',
            'metodo_pago' => 'tarjeta',
            'direccion_entrega' => null,
            'fecha_entrega' => now()->subDay()->toDateString(),
        ])->assertSessionHasErrors([
            'metodo_pago',
            'direccion_entrega',
            'fecha_entrega',
        ]);

        $this->post('/checkout', [
            'tipo_entrega' => 'express',
            'metodo_pago' => 'efectivo',
            'direccion_entrega' => 'Calle de prueba 10',
            'fecha_entrega' => now()->addDay()->toDateString(),
        ])->assertSessionHasErrors('tipo_entrega');
    }

    public function test_guest_cart_redirects_to_login_and_registration_creates_customer(): void
    {
        $this->get('/carrito')->assertRedirect(route('login'));

        $this->post('/registro', [
            'nombre' => 'Nuevo Cliente',
            'correo' => 'nuevo@example.com',
            'password' => 'ClaveSegura123',
            'password_confirmation' => 'ClaveSegura123',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('usuarios', [
            'correo' => 'nuevo@example.com',
            'id_rol' => 2,
        ]);
        $registeredUser = Usuario::where('correo', 'nuevo@example.com')->firstOrFail();
        $this->assertSame('cliente', $registeredUser->rol->nombre);
        $this->assertNotSame('ClaveSegura123', $registeredUser->contrasena_hash);
        $this->assertTrue(Hash::check('ClaveSegura123', $registeredUser->contrasena_hash));
    }

    public function test_registration_creates_the_client_role_if_it_is_missing(): void
    {
        Rol::where('nombre', 'cliente')->update(['nombre' => 'cliente-anterior']);

        $this->post('/registro', [
            'nombre' => 'Cliente sin rol previo',
            'correo' => 'cliente-sin-rol@example.com',
            'password' => 'ClaveSegura123',
            'password_confirmation' => 'ClaveSegura123',
        ])->assertRedirect(route('home'));

        $clientRole = Rol::where('nombre', 'cliente')->firstOrFail();
        $this->assertDatabaseHas('usuarios', [
            'correo' => 'cliente-sin-rol@example.com',
            'id_rol' => $clientRole->id_rol,
        ]);
        $registeredUser = Usuario::where('correo', 'cliente-sin-rol@example.com')->firstOrFail();
        $this->assertSame('cliente', $registeredUser->rol->nombre);
        $this->assertTrue(Hash::check('ClaveSegura123', $registeredUser->contrasena_hash));
    }

    public function test_customer_can_update_and_delete_cart_items_update_profile_submit_reviews_and_logout(): void
    {
        $customer = Usuario::where('correo', 'sofia.cliente@correo.com')->firstOrFail();
        $product = Producto::where('nombre', 'Chocolate clásico')->firstOrFail();
        $item = CarritoItem::create([
            'id_usuario' => $customer->id_usuario,
            'id_producto' => $product->id_producto,
            'cantidad' => 1,
        ]);
        $this->actingAs($customer);

        $this->patch(route('cart.update', $item->id_item), ['cantidad' => 3])
            ->assertRedirect();
        $this->assertDatabaseHas('carrito_items', [
            'id_item' => $item->id_item,
            'cantidad' => 3,
        ]);
        $this->delete(route('cart.destroy', $item->id_item))->assertRedirect();
        $this->assertDatabaseMissing('carrito_items', ['id_item' => $item->id_item]);

        $this->patch('/perfil', [
            'nombre' => 'Sofía Actualizada',
            'correo' => $customer->correo,
            'telefono' => '9999-1234',
            'direccion' => 'Nueva dirección',
        ])->assertRedirect();
        $this->assertDatabaseHas('usuarios', [
            'id_usuario' => $customer->id_usuario,
            'nombre' => 'Sofía Actualizada',
            'direccion' => 'Nueva dirección',
        ]);

        $this->post(route('reviews.store', $product->id_producto), [
            'calificacion' => 5,
            'comentario' => 'Excelente producto',
        ])->assertRedirect();
        $this->assertDatabaseHas('resenas', [
            'id_usuario' => $customer->id_usuario,
            'id_producto' => $product->id_producto,
            'calificacion' => 5,
        ]);

        $otherCustomer = Usuario::where('correo', 'carlos.cliente@correo.com')->firstOrFail();
        $otherOrder = Pedido::create([
            'id_usuario' => $otherCustomer->id_usuario,
            'direccion_entrega' => 'Dirección privada',
            'fecha_pedido' => now(),
            'fecha_entrega' => now()->addDay(),
            'estado' => 'pendiente',
            'total' => 30,
        ]);
        $this->get(route('orders.show', $otherOrder->id_pedido))->assertNotFound();

        $this->post('/logout')->assertRedirect(route('home'));
        $this->get('/perfil')->assertRedirect(route('login'));
    }
}

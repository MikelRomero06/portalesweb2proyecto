<?php

namespace Tests\Feature;

use App\Models\CarritoItem;
use App\Models\Categoria;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Resena;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            'direccion_entrega' => 'Calle de prueba 10',
            'fecha_entrega' => now()->addDay()->toDateString(),
        ])->assertRedirect(route('orders.show', 1));

        $this->assertDatabaseHas('pedidos', [
            'id_usuario' => $customer->id_usuario,
            'total' => 70,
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
            ->assertInertia(fn (Assert $page) => $page->component('Orders/Show')->where('order.total', '70.00'));
        $this->get('/pedidos')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Orders/Index')->has('orders.data', 1));
    }

    public function test_admin_routes_are_role_protected_and_render_dashboard(): void
    {
        $customer = Usuario::where('correo', 'sofia.cliente@correo.com')->firstOrFail();
        $this->actingAs($customer)->get('/admin')->assertForbidden();

        $admin = Usuario::where('correo', 'admin@enchantebakery.com')->firstOrFail();
        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('stats.products', 38));

        $this->get('/admin/productos')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Products')->has('products.data', 15));
        $this->get('/admin/categorias')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Categories')->has('categories'));
        $this->get('/admin/pedidos')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Orders')->has('orders.data'));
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
    }

    public function test_admin_can_create_catalog_records_and_update_order_status(): void
    {
        $admin = Usuario::where('correo', 'admin@enchantebakery.com')->firstOrFail();
        $this->actingAs($admin);

        $this->post('/admin/categorias', [
            'nombre' => 'Categoría web temporal',
            'activa' => true,
        ])->assertRedirect()->assertSessionHas('success');
        $category = Categoria::where('nombre', 'Categoría web temporal')->firstOrFail();
        $this->patch(route('admin.categories.update', $category->id_categoria), [
            'nombre' => 'Categoría web editada',
            'activa' => true,
            'parent_id' => null,
        ])->assertRedirect();
        $this->assertDatabaseHas('categorias', [
            'id_categoria' => $category->id_categoria,
            'nombre' => 'Categoría web editada',
        ]);

        $this->post('/admin/productos', [
            'id_categoria' => $category->id_categoria,
            'nombre' => 'Producto de prueba',
            'descripcion' => 'Descripción',
            'precio' => 25,
            'disponible' => true,
            'es_personalizable' => false,
        ])->assertRedirect();
        $product = Producto::where('nombre', 'Producto de prueba')->firstOrFail();
        $this->assertDatabaseHas('productos', ['nombre' => 'Producto de prueba', 'precio' => 25]);
        $this->patch(route('admin.products.update', $product->id_producto), [
            'id_categoria' => $category->id_categoria,
            'nombre' => 'Producto de prueba editado',
            'precio' => 30,
            'disponible' => true,
            'es_personalizable' => false,
        ])->assertRedirect();
        $this->assertDatabaseHas('productos', [
            'id_producto' => $product->id_producto,
            'nombre' => 'Producto de prueba editado',
            'precio' => 30,
        ]);
        $this->delete(route('admin.products.destroy', $product->id_producto))->assertRedirect();
        $this->delete(route('admin.categories.destroy', $category->id_categoria))->assertRedirect();
        $this->assertDatabaseMissing('productos', ['id_producto' => $product->id_producto]);
        $this->assertDatabaseMissing('categorias', ['id_categoria' => $category->id_categoria]);

        $customer = Usuario::where('correo', 'sofia.cliente@correo.com')->firstOrFail();
        $order = Pedido::create([
            'id_usuario' => $customer->id_usuario,
            'direccion_entrega' => 'Calle de prueba',
            'fecha_pedido' => now(),
            'fecha_entrega' => now()->addDay(),
            'estado' => 'pendiente',
            'total' => 30,
        ]);

        $this->patch(route('admin.orders.update', $order->id_pedido), ['estado' => 'en_preparacion'])
            ->assertRedirect();
        $this->assertDatabaseHas('pedidos', [
            'id_pedido' => $order->id_pedido,
            'estado' => 'en_preparacion',
        ]);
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

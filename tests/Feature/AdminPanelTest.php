<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\AdminLogin;
use App\Filament\Resources\PedidoResource\Pages\ListPedidos;
use App\Filament\Resources\ProductoResource\Pages\CreateProducto;
use App\Filament\Resources\ProductoResource\Pages\EditProducto;
use App\Models\Categoria;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Rol;
use App\Models\Usuario;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        Storage::fake('public');
        $this->seed();
        Filament::setCurrentPanel('admin');
    }

    public function test_guest_is_redirected_to_the_admin_login(): void
    {
        $this->get('/admin')
            ->assertRedirect('/admin/login');

        $this->get('/admin/login')->assertOk();
    }

    public function test_customer_cannot_access_the_admin_panel(): void
    {
        $customer = Usuario::where('correo', 'sofia.cliente@correo.com')->firstOrFail();

        $this->actingAs($customer)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_administrator_can_log_in_using_the_existing_email_field(): void
    {
        $administrator = $this->createAdministrator();

        Livewire::test(AdminLogin::class)
            ->set('data.correo', $administrator->correo)
            ->set('data.password', 'AdminPass123!')
            ->call('authenticate')
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($administrator, 'web');
    }

    public function test_seeded_administrator_can_log_in_with_the_seeded_credentials(): void
    {
        $administrator = Usuario::where('correo', 'admin@enchantebakery.com')->firstOrFail();

        Livewire::test(AdminLogin::class)
            ->set('data.correo', 'admin@enchantebakery.com')
            ->set('data.password', 'Admin1234*')
            ->call('authenticate')
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($administrator, 'web');
    }

    public function test_administrator_can_create_a_product_with_an_image(): void
    {
        Storage::fake('public');

        $administrator = $this->createAdministrator();
        $category = Categoria::where('activa', true)->firstOrFail();
        $this->actingAs($administrator);

        $this->get('/admin/productos')->assertOk();

        Livewire::test(CreateProducto::class)
            ->fillForm([
                'nombre' => 'Producto desde Filament',
                'id_categoria' => $category->id_categoria,
                'descripcion' => 'Descripción de prueba',
                'precio' => '42.50',
                'imagen_url' => UploadedFile::fake()->image('producto.jpg'),
                'disponible' => true,
                'es_personalizable' => false,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('productos', [
            'id_categoria' => $category->id_categoria,
            'nombre' => 'Producto desde Filament',
            'descripcion' => 'Descripción de prueba',
            'precio' => '42.50',
            'disponible' => true,
            'es_personalizable' => false,
        ]);

        $product = Producto::where('nombre', 'Producto desde Filament')->firstOrFail();
        $this->assertNotEmpty($product->getRawOriginal('imagen_url'));
        Storage::disk('public')->assertExists($product->getRawOriginal('imagen_url'));
    }

    public function test_administrator_can_open_dashboard_and_catalog_management_routes(): void
    {
        $administrator = $this->createAdministrator();
        $product = Producto::firstOrFail();
        $category = Categoria::firstOrFail();

        $this->actingAs($administrator);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Volver al inicio');
        $this->get('/admin/productos')->assertOk();
        $this->get('/admin/productos/create')->assertOk();
        $this->get("/admin/productos/{$product->id_producto}/edit")->assertOk();
        $this->get('/admin/categorias')->assertOk();
        $this->get('/admin/categorias/create')->assertOk();
        $this->get("/admin/categorias/{$category->id_categoria}/edit")->assertOk();
    }

    public function test_administrator_can_edit_a_product_and_keep_its_uploaded_image_state(): void
    {
        Storage::fake('public');

        $administrator = $this->createAdministrator();
        $product = Producto::firstOrFail();
        $existingImagePath = UploadedFile::fake()
            ->image('existing-product.jpg')
            ->store('menu', 'public');
        $product->update(['imagen_url' => $existingImagePath]);
        $this->actingAs($administrator);

        Livewire::test(EditProducto::class, ['record' => $product->getRouteKey()])
            ->fillForm([
                'nombre' => 'Producto editado desde Filament',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('productos', [
            'id_producto' => $product->id_producto,
            'nombre' => 'Producto editado desde Filament',
            'imagen_url' => $existingImagePath,
        ]);
    }

    public function test_administrator_can_view_pending_orders_and_change_status_from_the_view_action(): void
    {
        $administrator = $this->createAdministrator();
        $customer = Usuario::where('correo', 'sofia.cliente@correo.com')->firstOrFail();
        $order = Pedido::create([
            'id_usuario' => $customer->id_usuario,
            'tipo_entrega' => 'domicilio',
            'metodo_pago' => 'transferencia',
            'direccion_entrega' => 'Calle de prueba',
            'costo_envio' => 40,
            'fecha_pedido' => now(),
            'fecha_entrega' => now()->addDay(),
            'estado' => 'pendiente',
            'total' => 100,
        ]);
        Pedido::create([
            'id_usuario' => $customer->id_usuario,
            'tipo_entrega' => 'domicilio',
            'metodo_pago' => 'transferencia',
            'direccion_entrega' => null,
            'costo_envio' => 40,
            'fecha_pedido' => now(),
            'fecha_entrega' => now()->addDay(),
            'estado' => 'pendiente',
            'total' => 80,
        ]);
        $this->actingAs($administrator);

        $this->get('/admin/pedidos')
            ->assertOk()
            ->assertSee($customer->nombre)
            ->assertSee('Pendiente')
            ->assertDontSee($customer->correo)
            ->assertDontSee($customer->telefono);

        $ordersPage = Livewire::test(ListPedidos::class)
            ->assertTableRecordActionsExistInOrder(['view']);

        $this->assertSame(
            ['id_pedido', 'usuario.nombre', 'fecha_pedido', 'estado'],
            array_keys($ordersPage->instance()->getTable()->getColumns()),
        );

        Livewire::test(ListPedidos::class)
            ->mountTableAction('view', $order)
            ->assertSchemaComponentStateSet('usuario.correo', $customer->correo)
            ->assertSchemaComponentStateSet('usuario.telefono', $customer->telefono)
            ->assertSchemaComponentStateSet('direccion_entrega', 'Calle de prueba');

        $ordersPage
            ->callTableAction('view.changeStatus', $order, ['estado' => 'en_preparacion'])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('pedidos', [
            'id_pedido' => $order->id_pedido,
            'estado' => 'en_preparacion',
        ]);
    }

    private function createAdministrator(): Usuario
    {
        $role = Rol::where('nombre', 'administrador')->firstOrFail();

        return Usuario::create([
            'id_rol' => $role->id_rol,
            'nombre' => 'Administrador de prueba',
            'correo' => 'admin-panel@example.test',
            'contrasena_hash' => Hash::make('AdminPass123!'),
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\AdminLogin;
use App\Filament\Resources\ProductoResource\Pages\CreateProducto;
use App\Models\Categoria;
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

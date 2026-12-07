<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MenuApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed();
    }

    public function test_menu_contains_the_full_catalog_and_exact_prices(): void
    {
        $this->assertDatabaseCount('productos', 38);

        $menu = $this->getJson('/api/menu')
            ->assertOk()
            ->assertJsonPath('0.nombre', 'Cookies')
            ->assertJsonPath('1.nombre', 'Postres')
            ->json();
        $menuProducts = collect($menu)->sum(fn ($category) => count($category['productos'])
            + collect($category['subcategorias'])->sum(fn ($subcategory) => count($subcategory['productos'])));
        $this->assertSame(38, $menuProducts);

        $this->assertDatabaseHas('productos', [
            'nombre' => 'Chocolate y pistacho',
            'precio' => 55,
            'es_personalizable' => false,
        ]);
        $this->assertDatabaseHas('productos', [
            'nombre' => 'Vainilla',
            'precio' => 35,
            'es_personalizable' => true,
        ]);
    }

    public function test_menu_includes_direct_root_products_and_hides_products_under_inactive_roots(): void
    {
        $cookies = Categoria::where('nombre', 'Cookies')->firstOrFail();
        $rootProduct = Producto::create([
            'id_categoria' => $cookies->id_categoria,
            'nombre' => 'Galleta de temporada',
            'precio' => 45,
            'disponible' => true,
        ]);

        $this->getJson('/api/menu')
            ->assertOk()
            ->assertJsonFragment(['nombre' => 'Galleta de temporada']);
        $this->getJson('/api/productos/'.$rootProduct->id_producto)->assertOk();

        $cookies->update(['activa' => false]);
        $this->getJson('/api/menu')
            ->assertOk()
            ->assertJsonMissing(['nombre' => 'Cookies']);
        $this->getJson('/api/productos/'.$rootProduct->id_producto)->assertNotFound();
        $this->get('/menu/'.$rootProduct->id_producto)->assertNotFound();
    }

    public function test_catalog_filters_include_products_in_a_root_category(): void
    {
        $cookies = Categoria::where('nombre', 'Cookies')->firstOrFail();

        $this->getJson('/api/productos?id_categoria='.$cookies->id_categoria.'&precio_max=30')
            ->assertOk()
            ->assertJsonCount(5)
            ->assertJsonFragment(['nombre' => 'Chocolate clásico'])
            ->assertJsonFragment(['nombre' => 'Limon'])
            ->assertJsonFragment(['nombre' => 'Canela']);
    }

    public function test_image_urls_follow_the_host_used_for_the_api_request(): void
    {
        $producto = Producto::where('nombre', 'Chocolate clásico')->firstOrFail();
        $producto->update(['imagen_url' => 'menu/chocolate.jpg']);

        $this->getJson('http://192.168.12.245:1467/api/productos?id_categoria='.$producto->id_categoria)
            ->assertOk()
            ->assertJsonFragment([
                'imagen_url' => 'http://192.168.12.245:1467/storage/menu/chocolate.jpg',
            ]);

        $producto->update(['imagen_url' => 'public\\images\\brownie.png']);

        $this->getJson('http://192.168.12.245:1467/api/productos?id_categoria='.$producto->id_categoria)
            ->assertOk()
            ->assertJsonFragment([
                'imagen_url' => 'http://192.168.12.245:1467/images/brownie.png',
            ]);
    }

    public function test_catalog_image_seeding_fills_only_missing_images(): void
    {
        $producto = Producto::where('nombre', 'Chocolate clásico')->firstOrFail();
        $this->assertSame('images/choco_pista.png', $producto->getRawOriginal('imagen_url'));
        Storage::disk('public')->assertExists('images/choco_pista.png');

        $producto->update(['imagen_url' => 'menu/custom-chocolate.jpg']);
        $this->seed(\Database\Seeders\ProductoImagenSeeder::class);

        $this->assertSame('menu/custom-chocolate.jpg', $producto->fresh()->getRawOriginal('imagen_url'));
    }

    public function test_product_images_are_saved_on_the_public_menu_disk(): void
    {
        Storage::fake('public');
        $producto = Producto::where('nombre', 'Chocolate clásico')->firstOrFail();
        $adminToken = $this->apiToken('admin@enchantebakery.com', 'Admin1234*');

        $this->withToken($adminToken)->post('/api/productos/'.$producto->id_producto.'/imagen', [
            'imagen' => UploadedFile::fake()->create('chocolate.jpg', 100, 'image/jpeg'),
        ])->assertOk()->assertJsonPath('imagen_url', fn ($url) => str_contains($url, '/storage/menu/'));

        $this->assertCount(1, Storage::disk('public')->allFiles('menu'));
    }

    public function test_personalized_orders_use_catalog_prices_and_appear_in_reports(): void
    {
        $usuario = Usuario::where('correo', 'sofia.cliente@correo.com')->firstOrFail();
        $cakepop = Producto::where('nombre', 'Vainilla')
            ->where('es_personalizable', true)
            ->firstOrFail();
        $clientToken = $this->apiToken('sofia.cliente@correo.com', 'Cliente1234*');
        $adminToken = $this->apiToken('admin@enchantebakery.com', 'Admin1234*');

        $this->withToken($clientToken)->postJson('/api/pedidos', [
            'tipo_entrega' => 'domicilio',
            'metodo_pago' => 'transferencia',
            'direccion_entrega' => 'Calle de prueba 10',
            'id_usuario' => $usuario->id_usuario,
            'fecha_entrega' => now()->addDay()->toDateTimeString(),
            'items' => [[
                'id_producto' => $cakepop->id_producto,
                'cantidad' => 2,
                'sabor' => 'Vainilla',
                'detalles_especiales' => 'Diseño floral',
            ]],
        ])
            ->assertCreated()
            ->assertJsonPath('tipo_entrega', 'domicilio')
            ->assertJsonPath('costo_envio', '40.00')
            ->assertJsonPath('total', '110.00')
            ->assertJsonPath('detalles.0.detalles_especiales', 'Diseño floral');

        $this->app['auth']->forgetGuards();
        $this->withToken($adminToken)->getJson('/api/pedidos/reportes')
            ->assertOk()
            ->assertJsonPath('total_ventas', 110)
            ->assertJsonPath('productos_mas_vendidos.0.total_ingresos', 70)
            ->assertJsonPath('productos_mas_vendidos.0.total_unidades', 2);
    }

    public function test_api_allows_cross_origin_preflight_requests(): void
    {
        $this->call('OPTIONS', '/api/menu', [], [], [], [
            'HTTP_ORIGIN' => 'https://frontend.example',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ])
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', '*');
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

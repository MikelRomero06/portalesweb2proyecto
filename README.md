# Enchanté Bakery — backend

Backend API Laravel 12 para el catálogo, carrito, pedidos, reseñas e imágenes del menú.

## Preparación

```powershell
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File -Path database\database.sqlite -Force
php artisan migrate --seed
php artisan storage:link
```

SQLite queda como opción predeterminada para desarrollo local sin servidor de base de datos. Para MySQL, cambia en `.env` `DB_CONNECTION=mysql` y configura `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD`. Usa `negociosweb` como usuario y escribe la clave proporcionada únicamente en el `.env` local, que no se versiona. El nombre de la base de datos y el puerto MySQL deben coincidir con los que haya creado el administrador; el puerto `1467` indicado abajo es para la API, no para MySQL.

Si MySQL corre en la misma máquina que Laravel, usa `DB_HOST=127.0.0.1` y el puerto MySQL configurado (normalmente `3306`). Si la BD está en otro servidor de la red, `DB_HOST` debe ser su IP/nombre y `DB_PORT` el puerto MySQL: para una BD en la máquina interna sería `192.168.12.245`, y para una BD realmente alojada en el servidor público sería `190.97.188.151`. No habilites acceso público a MySQL salvo que esté requerido y protegido por firewall; las direcciones de API de la tabla no implican que MySQL esté escuchando en esas IP.

Los seeders cargan los dos roles, tres cuentas de prueba y los 38 productos con precios del menú. El administrador de prueba es `admin@enchantebakery.com` y sus credenciales de desarrollo están definidas en `UsuarioSeeder`.

## Direcciones de acceso

En cada modo actualiza `APP_URL` en `.env` para que las URLs de imágenes se generen con el host público usado por los clientes:

| Modo | `APP_URL` | Comando para iniciar la API |
| --- | --- | --- |
| Localhost | `http://127.0.0.1:8000` | `php artisan serve --host=127.0.0.1 --port=8000` |
| Red interna | `http://192.168.12.245:1467` | `php artisan serve --host=0.0.0.0 --port=1467` |
| Externo | `http://190.97.188.151:1467` | `php artisan serve --host=0.0.0.0 --port=1467` |

El servidor debe tener permiso de escuchar en el puerto y el firewall/NAT debe permitir el tráfico correspondiente. Para uso público real, termina HTTPS en un proxy web, configura `APP_ENV=production` y `APP_DEBUG=false`, y no expongas directamente el servidor de desarrollo de Artisan. Mantén MySQL accesible solo desde la aplicación/red de confianza; `DB_HOST` y `DB_PORT` son independientes de la dirección y puerto de la API.

## Menú e imágenes

- `GET /api/menu`: categorías raíz, subcategorías y productos.
- `GET /api/productos`: catálogo; filtros opcionales `buscar`, `id_categoria`, `precio_min`, `precio_max`, `disponible` y `es_personalizable`.
- `POST /api/productos/{id}/imagen`: carga una imagen en el campo multipart `imagen` (JPG, PNG o WebP; máximo 5 MB).

Guarda las imágenes en `storage/app/public/menu`; `php artisan storage:link` crea el enlace `public/storage`. La API devuelve `imagen_url` como URL absoluta usando el host de la petición. Al cambiar de modo, usa el mismo `APP_URL` que la dirección de API de ese modo.

## Acceso a la API

Las lecturas públicas se limitan al menú, categorías y productos activos, y reseñas. Las operaciones de escritura y los datos de cuenta/carrito/pedidos requieren un token Sanctum; administración de usuarios, roles, catálogo y reportes requiere además el rol `administrador`.

Solicita un token con `POST /api/auth/login`:

```json
{
  "correo": "sofia.cliente@correo.com",
  "password": "contraseña",
  "device_name": "frontend"
}
```

Envía el valor `token` de la respuesta en `Authorization: Bearer <token>`. Cierra esa sesión de API con `POST /api/auth/logout`. Los usuarios solo pueden consultar y modificar sus propios carritos, pedidos y reseñas; los tokens se pueden emitir para cuentas reales y las cuentas de prueba sembradas.

## Migraciones y seeders

En un entorno existente, conserva los datos y aplica migraciones/seeders con:

```powershell
php artisan migrate --seed
```

La creación de pedidos web usa las columnas de entrega y pago de `2026_12_05_000000_add_delivery_fields_to_pedidos_table`; en bases existentes, ejecuta `php artisan migrate` antes de usar el checkout.

Solo en una base local desechable, para empezar desde cero (esto elimina todas las tablas y datos):

```powershell
php artisan migrate:fresh --seed
```

## Cuentas de prueba

Los seeders crean `admin@enchantebakery.com`, `sofia.cliente@correo.com` y `carlos.cliente@correo.com`. Las contraseñas de desarrollo se mantienen en `database/seeders/UsuarioSeeder.php`; cámbialas antes de usar datos de prueba en un entorno compartido.

## Web con Inertia y Vue

El guard web autentica contra `usuarios` (`correo` y `contrasena_hash`). Los controladores responden con nombres de componentes Inertia bajo `resources/js/Pages/`. El middleware comparte `auth.user`, `cartCount` y `flash`, y las peticiones de formularios usan el middleware web/CSRF de Laravel. El panel administrativo de Filament está aislado bajo `/admin`; usa el mismo guard web y el modelo `Usuario`, y solo permite el acceso al rol `administrador`. Sus rutas se registran mediante `AdminPanelProvider`, sin modificar las rutas públicas de `routes/web.php`. El middleware `admin` existente permanece disponible para la API.

### Alta de productos en Filament

Inicia sesión en `http://127.0.0.1:8000/admin` con una cuenta cuyo rol sea `administrador`. El panel incluye un dashboard con estadísticas, administración de productos y categorías, y una lista de pedidos pendientes. En cada pedido puedes cambiar el estado manualmente o marcarlo directamente como entregado. Los productos admiten nombre, categoría activa, descripción, precio, disponibilidad, personalización e imagen. Las categorías pueden activarse o desactivarse; los registros relacionados no se pueden eliminar mientras tengan productos, pedidos, reseñas o subcategorías asociadas.

El panel usa el color principal granate de la tienda (`#6E0D25`). Las imágenes nuevas se guardan en `storage/app/public/menu` y su ruta relativa se registra en `imagen_url`; ejecuta `php artisan storage:link` si el enlace público todavía no existe. No requiere modificar Vite, Vue ni Vuetify.

Filament registra el dashboard en `GET /admin` y las rutas de lista, alta y edición en `/admin/productos` y `/admin/categorias`; los pedidos se administran en `/admin/pedidos`, que muestra pendientes primero. El acceso y las operaciones del panel requieren una sesión web con rol `administrador`.

Rutas nombradas para navegación:

| Ruta | Nombre | Página/uso |
| --- | --- | --- |
| `GET /` | `home` | `Home/Index`: categorías y productos destacados |
| `GET /menu` | `menu.index` | `Menu/Index`: productos paginados, categorías y filtros |
| `GET /menu/{producto}` | `menu.show` | `Menu/Show`: producto, reseñas y relacionados |
| `GET /login`, `POST /login` | `login`, `login.store` | `Auth/Login` |
| `GET /registro`, `POST /registro` | `register`, `register.store` | `Auth/Register` |
| `GET /carrito`, `POST /carrito`, `PATCH/DELETE /carrito/{item}` | `cart.*` | `Cart/Index`, carrito persistido por usuario |
| `GET/POST /checkout` | `checkout`, `checkout.store` | `Checkout/Index`, crea pedido y detalles en una transacción |
| `GET /pedidos`, `GET /pedidos/{pedido}` | `orders.index`, `orders.show` | `Orders/Index`, `Orders/Show` |
| `GET/PATCH /perfil` | `profile.show`, `profile.update` | `Profile/Show` |
| `POST /menu/{producto}/resenas` | `reviews.store` | Agrega reseña con sesión autenticada |

Para desarrollo local, abre terminales separadas y ejecuta:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
npm run dev
```

Para generar assets sin el servidor Vite en ejecución, usa `npm run build`.

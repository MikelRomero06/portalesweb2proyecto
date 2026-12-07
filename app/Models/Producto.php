<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class Producto extends Model
{
    protected $table = 'productos';
    protected $primaryKey = 'id_producto';

    protected $fillable = [
        'id_categoria',
        'nombre',
        'descripcion',
        'precio',
        'imagen_url',
        'disponible',
        'es_personalizable',
    ];

    protected $casts = [
        'precio' => 'decimal:2',
        'disponible' => 'boolean',
        'es_personalizable' => 'boolean',
    ];

    public function getImagenUrlAttribute(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $value = str_replace('\\', '/', $value);

        if (Str::startsWith($value, ['http://', 'https://'])) {
            return $value;
        }

        $path = ltrim($value, '/');

        if (Str::startsWith($path, 'public/images/')) {
            $path = Str::after($path, 'public/');
        } elseif (Str::startsWith($path, 'storage/app/public/')) {
            $path = Str::after($path, 'storage/app/public/');
        } elseif (Str::startsWith($path, 'storage/')) {
            $path = Str::after($path, 'storage/');
        }

        $request = request();
        $baseUrl = $request->route()
            ? $request->getSchemeAndHttpHost()
            : rtrim((string) config('app.url'), '/');

        $urlPath = Str::startsWith($path, 'images/')
            ? $path
            : 'storage/'.$path;

        return $baseUrl.'/'.$urlPath;
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'id_categoria', 'id_categoria');
    }

    public function scopeVisibleInCatalog(Builder $query): Builder
    {
        return $query->where('disponible', true)
            ->whereHas('categoria', fn (Builder $category) => $category
                ->where('activa', true)
                ->where(fn (Builder $category) => $category
                    ->whereNull('parent_id')
                    ->orWhereHas('padre', fn (Builder $parent) => $parent->where('activa', true))));
    }

    public function carritoItems(): HasMany
    {
        return $this->hasMany(CarritoItem::class, 'id_producto', 'id_producto');
    }

    public function detallePedidos(): HasMany
    {
        return $this->hasMany(DetallePedido::class, 'id_producto', 'id_producto');
    }

    public function resenas(): HasMany
    {
        return $this->hasMany(Resena::class, 'id_producto', 'id_producto');
    }
}
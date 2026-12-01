<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class Usuario extends Authenticatable implements FilamentUser, HasName
{
    use HasApiTokens;

    protected $table = 'usuarios';

    protected $primaryKey = 'id_usuario';

    protected $fillable = [
        'id_rol',
        'nombre',
        'correo',
        'contrasena_hash',
        'telefono',
        'direccion',
    ];

    protected $hidden = [
        'contrasena_hash',
        'remember_token',
    ];

    protected $rememberTokenName = null;

    public function getAuthPasswordName(): string
    {
        return 'contrasena_hash';
    }

    public function getFilamentName(): string
    {
        return $this->nombre;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin'
            && $this->rol?->nombre === 'administrador';
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'id_rol', 'id_rol');
    }

    public function carritoItems(): HasMany
    {
        return $this->hasMany(CarritoItem::class, 'id_usuario', 'id_usuario');
    }

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'id_usuario', 'id_usuario');
    }

    public function resenas(): HasMany
    {
        return $this->hasMany(Resena::class, 'id_usuario', 'id_usuario');
    }
}

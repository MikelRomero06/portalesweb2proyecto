<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categoria extends Model
{
    protected $table = 'categorias';
    protected $primaryKey = 'id_categoria';

    protected $fillable = [
        'parent_id',
        'nombre',
        'activa',
    ];

    protected $casts = [
        'activa' => 'boolean',
    ];

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'id_categoria', 'id_categoria');
    }

    public function padre(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id', 'id_categoria');
    }

    public function subcategorias(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id', 'id_categoria');
    }
}
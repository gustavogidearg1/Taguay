<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Categoría de hacienda (Novillito, Ternera, Vaca...).
 * - codigo: código de producto en Finnegans, para cruzar los dos sistemas.
 * - grupo:  agrupa categorías para los reportes (Terneros/as, Novillos, Vacas...).
 */
class Categoria extends Model
{
    protected $table = 'categorias';

    protected $fillable = ['nombre', 'codigo', 'grupo', 'orden', 'activo'];

    protected $casts = [
        'activo' => 'boolean',
        'orden' => 'integer',
    ];

    public function haciendas()
    {
        return $this->hasMany(Hacienda::class);
    }

    public function tropas()
    {
        return $this->hasMany(Tropa::class);
    }

    /** Categorías activas, en el orden definido por el administrador. */
    public function scopeActivas($query)
    {
        return $query->where('activo', true)->orderBy('orden')->orderBy('nombre');
    }
}

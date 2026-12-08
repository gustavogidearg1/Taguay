<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Causa de muerte de hacienda. Es un catálogo para poder analizar la mortandad. */
class CausaMortandad extends Model
{
    protected $table = 'causas_mortandad';

    protected $fillable = ['nombre', 'orden', 'activo'];

    protected $casts = [
        'activo' => 'boolean',
        'orden' => 'integer',
    ];

    public function movimientos()
    {
        return $this->hasMany(HaciendaMovimiento::class);
    }
}

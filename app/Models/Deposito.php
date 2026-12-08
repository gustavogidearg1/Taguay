<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Depósito ganadero: el potrero, corral o lote donde está la hacienda.
 * Es permanente (a diferencia de los lotes agrícolas, que dependen de la campaña).
 * Equivale al "Depósito" de Finnegans.
 */
class Deposito extends Model
{
    protected $table = 'depositos';

    protected $fillable = ['establecimiento_id', 'nombre', 'superficie_ha', 'codfinneg', 'activo', 'observacion'];

    protected $casts = [
        'activo' => 'boolean',
        'superficie_ha' => 'decimal:2',
    ];

    public function establecimiento()
    {
        return $this->belongsTo(Establecimiento::class);
    }

    public function tropas()
    {
        return $this->hasMany(Tropa::class);
    }

    public function movimientos()
    {
        return $this->hasMany(HaciendaMovimiento::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Establecimiento extends Model
{
    protected $table = 'establecimientos';
    protected $fillable = ['nombre', 'ubicacion', 'codfinneg'];

    /** Depósitos ganaderos (potreros / corrales) del establecimiento. */
    public function depositos()
    {
        return $this->hasMany(Deposito::class);
    }

    public function haciendas()
    {
        return $this->hasMany(Hacienda::class);
    }

    /** Lotes del establecimiento (de todas las campañas). */
    public function lotes()
    {
        return $this->hasMany(Lote::class);
    }
}

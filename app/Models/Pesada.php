<?php

namespace App\Models;

use App\Support\Ganaderia;
use Illuminate\Database\Eloquent\Model;

/**
 * Pesada real de una tropa, hecha sobre una muestra (no hace falta pesar todos los animales).
 *
 * El promedio de la muestra se toma como el peso de toda la tropa. La GMD no se guarda acá:
 * se calcula comparando pesadas sucesivas (ver App\Services\Ganaderia\PesoService).
 */
class Pesada extends Model
{
    protected $table = 'pesadas';

    protected $fillable = [
        'tropa_id', 'movimiento_id', 'fecha', 'tipo', 'cabezas_pesadas', 'kilos_balanza',
        'desbaste_pct', 'kilos_netos', 'peso_promedio', 'cabezas_tropa', 'observacion',
        'origen_carga', 'user_id', 'editado_por', 'editado_at',
    ];

    protected $casts = [
        'fecha' => 'date',
        'cabezas_pesadas' => 'integer',
        'cabezas_tropa' => 'integer',
        'kilos_balanza' => 'decimal:2',
        'desbaste_pct' => 'decimal:2',
        'kilos_netos' => 'decimal:2',
        'peso_promedio' => 'decimal:2',
        'editado_at' => 'datetime',
    ];

    public function tropa()
    {
        return $this->belongsTo(Tropa::class);
    }

    public function movimiento()
    {
        return $this->belongsTo(HaciendaMovimiento::class, 'movimiento_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Administrador que hizo la última corrección (null = nunca se corrigió). */
    public function editor()
    {
        return $this->belongsTo(User::class, 'editado_por');
    }

    public function getTipoLabelAttribute(): string
    {
        return Ganaderia::TIPOS_PESADA[$this->tipo] ?? $this->tipo;
    }
}

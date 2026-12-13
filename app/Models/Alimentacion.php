<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Entrega de alimento a una tropa. No cambia el stock: suma al costo de la tropa.
 * Guarda el precio usado ese día, para que un cambio de precio posterior no la modifique.
 */
class Alimentacion extends Model
{
    protected $table = 'alimentaciones';

    protected $fillable = [
        'tropa_id', 'fecha', 'alimento_id', 'cantidad', 'unidad', 'kilos', 'cabezas_tropa',
        'precio_unitario', 'importe', 'observacion', 'origen_carga', 'user_id', 'editado_por', 'editado_at',
    ];

    protected $casts = [
        'fecha' => 'date',
        'cantidad' => 'decimal:2',
        'kilos' => 'decimal:2',
        'cabezas_tropa' => 'integer',
        'precio_unitario' => 'decimal:2',
        'importe' => 'decimal:2',
        'editado_at' => 'datetime',
    ];

    public function tropa()
    {
        return $this->belongsTo(Tropa::class);
    }

    public function alimento()
    {
        return $this->belongsTo(Alimento::class);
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

    /** Cantidad para mostrar: "20 rollos", "10.000 kg", "2,5 tn" (sin decimales si es entera). */
    public function getCantidadTextoAttribute(): string
    {
        $c = (float) $this->cantidad;
        $numero = number_format($c, floor($c) == $c ? 0 : 2, ',', '.');
        $plural = $c != 1 && ! in_array($this->unidad, ['kg', 'tn'], true);

        return $numero . ' ' . $this->unidad . ($plural ? 's' : '');
    }

    /** Kilos de alimento por cabeza en esta entrega. */
    public function getKilosPorCabezaAttribute(): ?float
    {
        return $this->kilos !== null && $this->cabezas_tropa > 0 ? round((float) $this->kilos / $this->cabezas_tropa, 2) : null;
    }
}

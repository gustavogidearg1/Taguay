<?php

namespace App\Models;

use App\Support\Ganaderia;
use Illuminate\Database\Eloquent\Model;

/**
 * Tropa: grupo de animales que se maneja junto (no hay seguimiento individual).
 *
 * Las cabezas y los kilos NO se guardan acá: se calculan sumando sus movimientos
 * (ver HaciendaMovimiento). Así el stock nunca se "pisa" y siempre se sabe cómo se llegó a él.
 */
class Tropa extends Model
{
    protected $table = 'tropas';

    protected $fillable = [
        'codigo', 'nombre', 'categoria_id', 'tenencia', 'propietario_id',
        'establecimiento_id', 'deposito_id', 'fecha_alta', 'origen', 'estado',
        'partida_finnegans', 'observacion', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'fecha_alta' => 'date',
    ];

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    public function propietario()
    {
        return $this->belongsTo(Organizacion::class, 'propietario_id');
    }

    public function establecimiento()
    {
        return $this->belongsTo(Establecimiento::class);
    }

    public function deposito()
    {
        return $this->belongsTo(Deposito::class);
    }

    public function movimientos()
    {
        return $this->hasMany(HaciendaMovimiento::class);
    }

    /** Tratamientos sanitarios propios (los heredados de una división los arma SanidadService). */
    public function tratamientos()
    {
        return $this->hasMany(Tratamiento::class);
    }

    public function alimentaciones()
    {
        return $this->hasMany(Alimentacion::class);
    }

    public function creador()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActivas($query)
    {
        return $query->where('estado', 'activa');
    }

    /** Código siguiente: T-0001, T-0002... */
    public static function siguienteCodigo(): string
    {
        $ultimo = (int) static::query()
            ->where('codigo', 'like', 'T-%')
            ->selectRaw("MAX(CAST(SUBSTRING(codigo, 3) AS UNSIGNED)) AS n")
            ->value('n');

        return 'T-' . str_pad((string) ($ultimo + 1), 4, '0', STR_PAD_LEFT);
    }

    /** Cabezas actuales (o a una fecha): suma de los movimientos con signo. */
    public function cabezas(?string $hasta = null): int
    {
        return (int) $this->movimientos()
            ->when($hasta, fn ($q) => $q->whereDate('fecha', '<=', $hasta))
            ->sum('cabezas');
    }

    /** Kilos actuales (o a una fecha). */
    public function kilos(?string $hasta = null): float
    {
        return (float) $this->movimientos()
            ->when($hasta, fn ($q) => $q->whereDate('fecha', '<=', $hasta))
            ->sum('kilos');
    }

    /** Peso promedio por cabeza. */
    public function pesoPromedio(?string $hasta = null): float
    {
        $cabezas = $this->cabezas($hasta);
        return $cabezas > 0 ? round($this->kilos($hasta) / $cabezas, 2) : 0.0;
    }

    /** "T-0012 · Novillito" o "T-0012 · Novillos feedlot julio" */
    public function getEtiquetaAttribute(): string
    {
        return $this->codigo . ' · ' . ($this->nombre ?: ($this->categoria->nombre ?? ''));
    }

    public function getTenenciaLabelAttribute(): string
    {
        return Ganaderia::TENENCIAS[$this->tenencia] ?? $this->tenencia;
    }
}

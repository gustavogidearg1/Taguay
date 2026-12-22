<?php

namespace App\Models;

use App\Support\Ganaderia;
use Illuminate\Database\Eloquent\Model;

/**
 * Renglón del "libro" de hacienda: un movimiento con signo en un depósito.
 *   cabezas > 0  → entra hacienda a ese depósito (ingreso, apertura, llegada de un traslado)
 *   cabezas < 0  → sale hacienda (mortandad, venta, salida de un traslado)
 *
 * El stock a cualquier fecha es la SUMA de estos renglones.
 * Los movimientos de dos renglones (traslado, división, cambio de categoría) comparten "grupo".
 */
class HaciendaMovimiento extends Model
{
    protected $table = 'hacienda_movimientos';

    protected $fillable = [
        'tropa_id', 'tipo', 'subtipo', 'fecha', 'cabezas', 'kilos', 'precio_kg', 'importe', 'categoria_id',
        'establecimiento_id', 'deposito_id', 'grupo', 'tropa_relacionada_id',
        'vendedor_id', 'consignatario_id', 'cliente_id', 'transportista', 'patente', 'destino',
        'documento_tipo', 'documento_numero', 'causa_mortandad_id', 'observacion',
        'origen_carga', 'user_id', 'updated_by',
    ];

    protected $casts = [
        'fecha' => 'date',
        'cabezas' => 'integer',
        'kilos' => 'decimal:2',
        'precio_kg' => 'decimal:2',
        'importe' => 'decimal:2',
    ];

    public function tropa()
    {
        return $this->belongsTo(Tropa::class);
    }

    public function tropaRelacionada()
    {
        return $this->belongsTo(Tropa::class, 'tropa_relacionada_id');
    }

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    public function establecimiento()
    {
        return $this->belongsTo(Establecimiento::class);
    }

    public function deposito()
    {
        return $this->belongsTo(Deposito::class);
    }

    public function vendedor()
    {
        return $this->belongsTo(Organizacion::class, 'vendedor_id');
    }

    public function consignatario()
    {
        return $this->belongsTo(Organizacion::class, 'consignatario_id');
    }

    public function cliente()
    {
        return $this->belongsTo(Organizacion::class, 'cliente_id');
    }

    public function causaMortandad()
    {
        return $this->belongsTo(CausaMortandad::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** La pesada real asociada a este renglón (pesada de control o de carga), si la hay. */
    public function pesada()
    {
        return $this->hasOne(Pesada::class, 'movimiento_id');
    }

    /** Quién corrigió el movimiento por última vez (administrador). */
    public function editor()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** Cuándo se corrigió: solo si alguien lo corrigió (updated_by), si no es null. */
    public function getEditadoAtAttribute()
    {
        return $this->updated_by ? $this->updated_at : null;
    }

    public function getTipoLabelAttribute(): string
    {
        return Ganaderia::TIPOS[$this->tipo] ?? $this->tipo;
    }

    /** Detalle del subtipo: "Compra", "Venta a frigorífico"... */
    public function getSubtipoLabelAttribute(): ?string
    {
        return Ganaderia::ORIGENES_INGRESO[$this->subtipo]
            ?? Ganaderia::TIPOS_SALIDA[$this->subtipo]
            ?? $this->subtipo;
    }
}

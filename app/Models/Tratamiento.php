<?php

namespace App\Models;

use App\Support\Ganaderia;
use Illuminate\Database\Eloquent\Model;

/**
 * Evento sanitario aplicado a una tropa (a toda o a una parte de sus cabezas).
 * No cambia el stock. Si el producto tiene carencia, la tropa no debería faenarse
 * antes de "carencia_hasta". Si tiene próxima aplicación, aparece en las alertas.
 */
class Tratamiento extends Model
{
    protected $table = 'tratamientos';

    protected $fillable = [
        'tropa_id', 'fecha', 'tipo', 'producto_sanitario_id', 'cabezas', 'cabezas_tropa', 'dosis', 'unidad',
        'cantidad_total', 'via', 'motivo', 'responsable', 'veterinario_id', 'lote_medicamento',
        'vencimiento_medicamento', 'dias_carencia', 'carencia_hasta', 'costo', 'proxima_fecha',
        'proxima_descripcion', 'proxima_estado', 'proxima_resuelta_por', 'observacion', 'origen_carga', 'user_id',
        'editado_por', 'editado_at',
    ];

    protected $casts = [
        'fecha' => 'date',
        'vencimiento_medicamento' => 'date',
        'carencia_hasta' => 'date',
        'proxima_fecha' => 'date',
        'cabezas' => 'integer',
        'cabezas_tropa' => 'integer',
        'dias_carencia' => 'integer',
        'dosis' => 'decimal:2',
        'cantidad_total' => 'decimal:2',
        'costo' => 'decimal:2',
        'editado_at' => 'datetime',
    ];

    public function tropa()
    {
        return $this->belongsTo(Tropa::class);
    }

    public function producto()
    {
        return $this->belongsTo(ProductoSanitario::class, 'producto_sanitario_id');
    }

    public function veterinario()
    {
        return $this->belongsTo(Organizacion::class, 'veterinario_id');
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
        return Ganaderia::TIPOS_TRATAMIENTO[$this->tipo] ?? $this->tipo;
    }

    public function getViaLabelAttribute(): ?string
    {
        return $this->via ? (Ganaderia::VIAS_APLICACION[$this->via] ?? $this->via) : null;
    }

    /** "Ivermectina 1 %" o, si no hay producto, el tipo de intervención. */
    public function getDescripcionAttribute(): string
    {
        return $this->producto->nombre ?? $this->tipo_label;
    }
}

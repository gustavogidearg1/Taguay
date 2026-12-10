<?php

namespace App\Models;

use App\Support\Ganaderia;
use Illuminate\Database\Eloquent\Model;

/**
 * Alimento que se le da a la hacienda: grano, silo, rollos, balanceado...
 * El precio es el vigente: se propone al cargar una entrega y se puede cambiar en cada una.
 */
class Alimento extends Model
{
    protected $table = 'alimentos';

    protected $fillable = [
        'nombre', 'tipo', 'unidad', 'kg_por_unidad', 'precio', 'precio_fecha', 'observacion', 'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'kg_por_unidad' => 'decimal:2',
        'precio' => 'decimal:2',
        'precio_fecha' => 'date',
    ];

    public function alimentaciones()
    {
        return $this->hasMany(Alimentacion::class);
    }

    public function getTipoLabelAttribute(): string
    {
        return Ganaderia::TIPOS_ALIMENTO[$this->tipo] ?? $this->tipo;
    }

    /** Cuántos kilos tiene una unidad (1 en kg, 1000 en tn, lo que se cargó en rollos o bolsas). */
    public function factorKilos(): ?float
    {
        $fijo = Ganaderia::UNIDADES_ALIMENTO[$this->unidad] ?? null;

        return $fijo ?? ($this->kg_por_unidad !== null ? (float) $this->kg_por_unidad : null);
    }
}

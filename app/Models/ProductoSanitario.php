<?php

namespace App\Models;

use App\Support\Ganaderia;
use Illuminate\Database\Eloquent\Model;

/**
 * Producto veterinario: vacuna, antiparasitario, antibiótico...
 * Los días de carencia se proponen solos al cargar un tratamiento con este producto.
 */
class ProductoSanitario extends Model
{
    protected $table = 'productos_sanitarios';

    protected $fillable = [
        'nombre', 'principio_activo', 'tipo', 'unidad', 'dosis_sugerida', 'dias_carencia', 'observacion', 'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'dias_carencia' => 'integer',
        'dosis_sugerida' => 'decimal:2',
    ];

    public function tratamientos()
    {
        return $this->hasMany(Tratamiento::class);
    }

    public function getTipoLabelAttribute(): string
    {
        return Ganaderia::TIPOS_PRODUCTO_SANITARIO[$this->tipo] ?? $this->tipo;
    }
}

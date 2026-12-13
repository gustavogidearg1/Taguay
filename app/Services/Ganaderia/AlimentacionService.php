<?php

namespace App\Services\Ganaderia;

use App\Models\Alimentacion;
use App\Models\Alimento;
use App\Models\Tropa;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reglas de alimentación: registrar las entregas de alimento a las tropas.
 *
 * Cada entrega guarda la cantidad en la unidad del alimento (kg, tn, rollos...), la misma cantidad
 * pasada a kilos (para la conversión alimenticia) y el precio usado ese día (para el costo).
 */
class AlimentacionService
{
    /**
     * Registra una entrega de alimento.
     * $d: fecha, alimento_id, cantidad, precio_unitario (vacío = precio vigente del alimento),
     *     observacion, origen_carga
     */
    public function registrar(Tropa $tropa, array $d, ?int $userId): Alimentacion
    {
        return DB::transaction(fn () => Alimentacion::create($this->datos($tropa, $d) + [
            'tropa_id' => $tropa->id,
            'origen_carga' => $d['origen_carga'] ?? 'campo',
            'user_id' => $userId,
        ]));
    }

    /**
     * Corrige una entrega ya cargada (solo el administrador). La tropa no cambia: si se cargó en
     * la tropa equivocada, se elimina y se carga de nuevo. Los kilos y el importe se recalculan.
     */
    public function actualizar(Alimentacion $alimentacion, array $d, ?int $userId): Alimentacion
    {
        return DB::transaction(function () use ($alimentacion, $d, $userId) {
            $alimentacion->update($this->datos($alimentacion->tropa, $d) + [
                'editado_por' => $userId,
                'editado_at' => now(),
            ]);

            return $alimentacion->refresh();
        });
    }

    /** Valida y calcula los datos de una entrega: kilos, cabezas de la tropa ese día e importe. */
    private function datos(Tropa $tropa, array $d): array
    {
        $cabezas = $tropa->cabezas($d['fecha']);
        if ($cabezas <= 0) {
            throw ValidationException::withMessages(['tropa_id' => "La tropa {$tropa->codigo} no tenía hacienda ese día."]);
        }

        $alimento = Alimento::findOrFail($d['alimento_id']);
        $cantidad = (float) $d['cantidad'];
        $factor = $alimento->factorKilos();

        // Si no se escribió el precio, se usa el vigente del catálogo
        $precio = isset($d['precio_unitario']) && $d['precio_unitario'] !== '' && $d['precio_unitario'] !== null
            ? (float) $d['precio_unitario']
            : ($alimento->precio !== null ? (float) $alimento->precio : null);

        return [
            'fecha' => $d['fecha'],
            'alimento_id' => $alimento->id,
            'cantidad' => $cantidad,
            'unidad' => $alimento->unidad,
            'kilos' => $factor !== null ? round($cantidad * $factor, 2) : null,
            'cabezas_tropa' => $cabezas,
            'precio_unitario' => $precio,
            'importe' => $precio !== null ? round($precio * $cantidad, 2) : null,
            'observacion' => $d['observacion'] ?? null,
        ];
    }

    public function eliminar(Alimentacion $alimentacion): void
    {
        $alimentacion->delete();
    }
}

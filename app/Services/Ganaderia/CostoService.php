<?php

namespace App\Services\Ganaderia;

use App\Models\Alimentacion;
use App\Models\HaciendaMovimiento;
use App\Models\Tratamiento;
use App\Models\Tropa;
use App\Support\Ganaderia;
use Illuminate\Support\Collection;

/**
 * Costo de cada tropa. No se guarda: se calcula al consultarlo, recorriendo su historia en orden.
 *
 * Idea: la tropa es una "bolsa" que va juntando costo (la compra, la sanidad, la alimentación).
 * - Cuando salen cabezas vendidas, se llevan su parte del costo: (cabezas que salen ÷ cabezas que había).
 *   Esa parte es el "costo de lo vendido", que se compara con el importe de la venta = resultado.
 * - Cuando la tropa se divide, la tropa nueva se lleva su parte del costo, igual que en una venta.
 * - Cuando mueren animales, el costo NO se va: lo absorben los que quedan (así se hace en la práctica).
 *
 * También se acumulan los kilos de alimento y los kilos producidos (lo que la tropa ganó en las
 * pesadas), para calcular el costo por kilo producido y la conversión alimenticia.
 */
class CostoService
{
    /** Claves que se acumulan y se reparten. */
    private const CLAVES = ['compra', 'sanidad', 'alimentacion', 'kg_alimento', 'kg_producidos'];

    /** Resultados ya calculados en este pedido (una tropa dividida consulta a su tropa de origen). */
    private array $cache = [];

    /**
     * Costo de una tropa.
     * Devuelve: actual (lo que tiene la hacienda que queda), vendido (lo que salió con las ventas),
     * total (actual + vendido), ventas (detalle con resultado), indicadores y avisos de datos faltantes.
     */
    public function tropa(Tropa $tropa, int $nivel = 0): array
    {
        if (isset($this->cache[$tropa->id])) {
            return $this->cache[$tropa->id];
        }

        $cero = array_fill_keys(self::CLAVES, 0.0);
        $actual = $cero;
        $vendido = $cero;
        $cedido = [];      // tropa hija => lo que se llevó al dividirse
        $ventas = [];
        $avisos = ['compra_sin_precio' => false, 'alimento_sin_precio' => 0, 'venta_sin_precio' => 0, 'heredado_de' => null];
        $cabezas = 0;

        foreach ($this->eventos($tropa) as $e) {
            switch ($e['clase']) {
                case 'entra':
                    /** @var HaciendaMovimiento $m */
                    $m = $e['dato'];
                    $cabezas += $m->cabezas;
                    if ($m->tropa_relacionada_id && in_array($m->tipo, ['division', 'cambio_categoria'], true)) {
                        // Salió de otra tropa: trae la parte del costo que le tocó
                        $madre = $m->tropaRelacionada;
                        if ($madre && $nivel < 10) {
                            $parte = $this->tropa($madre, $nivel + 1)['cedido'][$tropa->id] ?? $cero;
                            foreach (self::CLAVES as $k) {
                                $actual[$k] += $parte[$k];
                            }
                            $avisos['heredado_de'] = $madre->codigo;
                        }
                    } else {
                        // Ingreso o apertura: la compra
                        $actual['compra'] += (float) ($m->importe ?? 0);
                        $esCompra = $m->tipo === 'apertura' || in_array($m->subtipo, Ganaderia::INGRESOS_CON_PRECIO, true);
                        if ($esCompra && $m->importe === null && $tropa->tenencia === 'propia') {
                            $avisos['compra_sin_precio'] = true;
                        }
                    }
                    break;

                case 'tratamiento':
                    $actual['sanidad'] += (float) $e['dato']->costo;
                    break;

                case 'alimentacion':
                    $a = $e['dato'];
                    $actual['alimentacion'] += (float) ($a->importe ?? 0);
                    $actual['kg_alimento'] += (float) ($a->kilos ?? 0);
                    if ($a->importe === null) {
                        $avisos['alimento_sin_precio']++;
                    }
                    break;

                case 'movimiento':
                    $m = $e['dato'];
                    // Lo que la tropa ganó (o perdió) de peso: pesadas y ajustes por la balanza de salida
                    if ($m->tipo === 'pesada' || ($m->tipo === 'ajuste' && $m->subtipo === 'peso')) {
                        $actual['kg_producidos'] += (float) $m->kilos;
                    }
                    $cabezas += $m->cabezas;
                    break;

                case 'salen':
                    $m = $e['dato'];
                    $salen = abs($m->cabezas);
                    $proporcion = $cabezas > 0 ? min(1, $salen / $cabezas) : 0;
                    $parte = [];
                    foreach (self::CLAVES as $k) {
                        $parte[$k] = $actual[$k] * $proporcion;
                        $actual[$k] -= $parte[$k];
                    }
                    $cabezas -= $salen;

                    if ($m->tipo === 'salida') {
                        foreach (self::CLAVES as $k) {
                            $vendido[$k] += $parte[$k];
                        }
                        $costo = $parte['compra'] + $parte['sanidad'] + $parte['alimentacion'];
                        $conPrecio = in_array($m->subtipo, Ganaderia::SALIDAS_CON_PRECIO, true);
                        if ($conPrecio && $m->importe === null) {
                            $avisos['venta_sin_precio']++;
                        }
                        $ventas[] = [
                            'movimiento' => $m,
                            'cabezas' => $salen,
                            'kilos' => abs((float) $m->kilos),
                            'importe' => $m->importe !== null ? (float) $m->importe : null,
                            'costo' => $costo,
                            'resultado' => $conPrecio && $m->importe !== null ? (float) $m->importe - $costo : null,
                        ];
                    } else {
                        $cedido[$m->tropa_relacionada_id] = $parte;
                    }
                    break;
            }
        }

        $total = [];
        foreach (self::CLAVES as $k) {
            $total[$k] = $actual[$k] + $vendido[$k];
        }

        $costoActual = $actual['compra'] + $actual['sanidad'] + $actual['alimentacion'];
        $produccion = $total['sanidad'] + $total['alimentacion'];
        $kilosActuales = $tropa->kilos();
        $conResultado = array_filter($ventas, fn ($v) => $v['resultado'] !== null);

        return $this->cache[$tropa->id] = [
            'actual' => $actual,
            'vendido' => $vendido,
            'total' => $total,
            'cedido' => $cedido,
            'ventas' => $ventas,
            'avisos' => $avisos,
            'indicadores' => [
                'cabezas' => $cabezas,
                'kilos' => $kilosActuales,
                'costo_actual' => $costoActual,
                'costo_cabeza' => $cabezas > 0 ? $costoActual / $cabezas : null,
                'costo_kg_en_pie' => $kilosActuales > 0 ? $costoActual / $kilosActuales : null,
                'costo_produccion' => $produccion,
                'kg_producidos' => $total['kg_producidos'],
                'costo_kg_producido' => $total['kg_producidos'] > 0 ? $produccion / $total['kg_producidos'] : null,
                'kg_alimento' => $total['kg_alimento'],
                'conversion' => $total['kg_producidos'] > 0 && $total['kg_alimento'] > 0 ? $total['kg_alimento'] / $total['kg_producidos'] : null,
                'ventas_importe' => array_sum(array_map(fn ($v) => $v['importe'] ?? 0, $conResultado)),
                'ventas_costo' => array_sum(array_map(fn ($v) => $v['costo'], $conResultado)),
                'resultado' => $conResultado ? array_sum(array_map(fn ($v) => $v['resultado'], $conResultado)) : null,
            ],
        ];
    }

    /** Costo de varias tropas, para el tablero. */
    public function listado(Collection $tropas): Collection
    {
        return $tropas->map(fn (Tropa $t) => ['tropa' => $t] + $this->tropa($t));
    }

    /**
     * Historia de la tropa en orden: movimientos, tratamientos con costo y entregas de alimento.
     * En un mismo día, primero entra la hacienda, después los costos y por último lo que sale
     * (si se vacunó y se vendió el mismo día, la vacuna la "pagan" también los vendidos).
     */
    private function eventos(Tropa $tropa): Collection
    {
        $eventos = collect();

        foreach ($tropa->movimientos()->with('tropaRelacionada')->orderBy('fecha')->orderBy('id')->get() as $m) {
            $nace = in_array($m->tipo, ['ingreso', 'apertura'], true)
                || ($m->cabezas > 0 && $m->tropa_relacionada_id && in_array($m->tipo, ['division', 'cambio_categoria'], true));
            $sale = $m->cabezas < 0 && ($m->tipo === 'salida'
                || ($m->tropa_relacionada_id && in_array($m->tipo, ['division', 'cambio_categoria'], true)));

            $clase = $nace ? 'entra' : ($sale ? 'salen' : 'movimiento');
            $eventos->push(['fecha' => $m->fecha->toDateString(), 'orden' => $nace ? 0 : ($sale ? 2 : 1), 'id' => $m->id, 'clase' => $clase, 'dato' => $m]);
        }

        foreach (Tratamiento::where('tropa_id', $tropa->id)->whereNotNull('costo')->get() as $t) {
            $eventos->push(['fecha' => $t->fecha->toDateString(), 'orden' => 1, 'id' => $t->id, 'clase' => 'tratamiento', 'dato' => $t]);
        }

        foreach (Alimentacion::where('tropa_id', $tropa->id)->get() as $a) {
            $eventos->push(['fecha' => $a->fecha->toDateString(), 'orden' => 1, 'id' => $a->id, 'clase' => 'alimentacion', 'dato' => $a]);
        }

        return $eventos->sortBy([['fecha', 'asc'], ['orden', 'asc'], ['id', 'asc']])->values();
    }
}

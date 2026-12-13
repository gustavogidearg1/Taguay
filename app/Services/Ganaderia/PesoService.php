<?php

namespace App\Services\Ganaderia;

use App\Models\Pesada;
use App\Models\Tropa;
use Carbon\Carbon;

/**
 * Evolución del peso de una tropa: GMD y proyección.
 *
 * Tres ideas del relevamiento:
 * - Las pesadas son MUESTRAS independientes: no se asume que se pesaron los mismos animales.
 *   Lo que se compara es el promedio de una pesada contra el de la anterior.
 * - La GMD (ganancia media diaria) NO se carga: se calcula.
 *       GMD = (promedio de esta pesada − promedio de la anterior) ÷ días entre las dos
 * - El peso proyectado es una estimación (último peso real + GMD × días). Nunca reemplaza
 *   a una pesada: sirve para compararlo contra la próxima pesada real.
 */
class PesoService
{
    /**
     * Devuelve ['puntos' => [...], 'resumen' => [...]].
     *
     * Cada punto: fecha, tipo, etiqueta, promedio, cabezas_pesadas, cabezas_tropa, real,
     *             dias, ganancia, gmd, proyectado, desvio, pesada (o null en el punto inicial).
     */
    public function evolucion(Tropa $tropa): array
    {
        $puntos = [];

        // Punto de partida: el peso con el que nació la tropa (ingreso, apertura o división)
        $inicial = $tropa->movimientos()->where('cabezas', '>', 0)->orderBy('fecha')->orderBy('id')->first();
        if ($inicial && (float) $inicial->kilos > 0) {
            $puntos[] = [
                'fecha' => $inicial->fecha,
                'tipo' => 'inicial',
                'etiqueta' => 'Peso inicial (' . mb_strtolower($inicial->tipo_label) . ')',
                'promedio' => round((float) $inicial->kilos / $inicial->cabezas, 2),
                'cabezas_pesadas' => null,
                'cabezas_tropa' => (int) $inicial->cabezas,
                'real' => in_array($inicial->tipo, ['ingreso', 'apertura'], true),   // en una división es estimado
                'pesada' => null,
            ];
        }

        $pesadas = Pesada::with(['user', 'editor'])->where('tropa_id', $tropa->id)->orderBy('fecha')->orderBy('id')->get();
        foreach ($pesadas as $p) {
            $puntos[] = [
                'fecha' => $p->fecha,
                'tipo' => $p->tipo,
                'etiqueta' => $p->tipo_label,
                'promedio' => (float) $p->peso_promedio,
                'cabezas_pesadas' => $p->cabezas_pesadas,
                'cabezas_tropa' => $p->cabezas_tropa,
                'real' => true,
                'pesada' => $p,
            ];
        }

        // GMD de cada período y comparación contra lo que se esperaba
        $producidos = 0.0;
        foreach ($puntos as $i => &$punto) {
            $punto += ['dias' => null, 'ganancia' => null, 'gmd' => null, 'proyectado' => null, 'desvio' => null];
            if ($i === 0) {
                continue;
            }

            $anterior = $puntos[$i - 1];
            $dias = (int) $anterior['fecha']->diffInDays($punto['fecha']);
            $punto['dias'] = $dias;
            $punto['ganancia'] = round($punto['promedio'] - $anterior['promedio'], 2);
            $punto['gmd'] = $dias > 0 ? round($punto['ganancia'] / $dias, 3) : null;

            // Con la GMD del período anterior, ¿cuánto se esperaba que pesara hoy?
            if ($anterior['gmd'] !== null && $dias > 0) {
                $punto['proyectado'] = round($anterior['promedio'] + $anterior['gmd'] * $dias, 1);
                $punto['desvio'] = round($punto['promedio'] - $punto['proyectado'], 1);
            }

            // Kilos producidos: lo que ganó cada cabeza por las cabezas que había en ese momento
            $producidos += $punto['ganancia'] * $punto['cabezas_tropa'];
        }
        unset($punto);

        return ['puntos' => $puntos, 'resumen' => $this->resumen($tropa, $puntos, $producidos)];
    }

    private function resumen(Tropa $tropa, array $puntos, float $producidos): array
    {
        $r = [
            'pesadas' => count(array_filter($puntos, fn ($p) => $p['pesada'] !== null)),
            'ultimo_peso' => null, 'ultima_fecha' => null,
            'gmd_ultima' => null, 'gmd_acumulada' => null, 'dias_acumulados' => null,
            'ganancia_cabeza' => null, 'kilos_producidos' => null,
            'proyectado_hoy' => null, 'dias_desde_ultima' => null,
        ];

        if (! $puntos) {
            return $r;
        }

        $primero = $puntos[0];
        $ultimo = $puntos[count($puntos) - 1];
        $r['ultimo_peso'] = $ultimo['promedio'];
        $r['ultima_fecha'] = $ultimo['fecha'];
        $r['dias_desde_ultima'] = (int) $ultimo['fecha']->diffInDays(Carbon::today());

        if (count($puntos) < 2) {
            return $r;
        }

        $r['gmd_ultima'] = $ultimo['gmd'];
        $dias = (int) $primero['fecha']->diffInDays($ultimo['fecha']);
        $r['dias_acumulados'] = $dias;
        $r['ganancia_cabeza'] = round($ultimo['promedio'] - $primero['promedio'], 1);
        $r['gmd_acumulada'] = $dias > 0 ? round($r['ganancia_cabeza'] / $dias, 3) : null;
        $r['kilos_producidos'] = round($producidos);

        // Proyección a hoy: solo si la tropa sigue con hacienda y ya pasó al menos un día
        if ($tropa->estado === 'activa' && $ultimo['gmd'] !== null && $r['dias_desde_ultima'] > 0) {
            $r['proyectado_hoy'] = round($ultimo['promedio'] + $ultimo['gmd'] * $r['dias_desde_ultima'], 1);
        }

        return $r;
    }
}

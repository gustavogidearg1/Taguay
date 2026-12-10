<?php

namespace App\Services\Ganaderia;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Tablero de Dirección: stock de hacienda y su evolución en un período.
 *
 * Todo sale del libro `hacienda_movimientos` (renglones con signo), igual que el stock:
 * - el stock a una fecha es la suma de los renglones hasta ese día;
 * - el "puente" explica la diferencia entre el stock al inicio y al cierre, concepto por concepto;
 * - la evolución es el stock al cierre de cada mes.
 *
 * Filtros ($f): desde, hasta (Y-m-d), establecimiento_id y tenencia (opcionales), y alcance:
 * los establecimientos a los que está limitado el usuario (null = todos).
 */
class TableroService
{
    /**
     * Conceptos del puente, en el orden en que se muestran.
     * Cada renglón del libro cae en uno según su tipo y subtipo (ver concepto()).
     */
    public const CONCEPTOS = [
        'apertura'        => 'Saldo inicial cargado (apertura)',
        'compra'          => 'Compras',
        'nacimiento'      => 'Nacimientos',
        'hoteleria'       => 'Hotelería recibida',
        'venta_frigorifico'    => 'Ventas a frigorífico',
        'venta_consignatario'  => 'Ventas a consignatario',
        'devolucion_hoteleria' => 'Devolución de hotelería',
        'consumo_propio'  => 'Consumo propio',
        'otras_salidas'   => 'Otras salidas',
        'mortandad'       => 'Mortandad',
        'engorde'         => 'Engorde (pesadas)',
        'ajuste'          => 'Ajustes de recuento',
        'traslados'       => 'Traslados entre establecimientos (neto)',
    ];

    /** Arma todos los datos del tablero. */
    public function datos(array $f): array
    {
        $inicio = $this->total($f, $f['desde'], false);
        $cierre = $this->total($f, $f['hasta'], true);

        $evolucion = $this->evolucion($f);
        $porMes = [];
        foreach ($evolucion as $mes => $claves) {
            $fila = ['mes' => $mes, 'propia' => 0, 'terceros' => 0, 'cabezas' => 0, 'kilos' => 0.0];
            foreach ($claves as $c) {
                $fila[$c['tenencia']] += $c['cabezas'];
                $fila['cabezas'] += $c['cabezas'];
                $fila['kilos'] += $c['kilos'];
            }
            $porMes[] = $fila;
        }

        return [
            'inicio' => $inicio,
            'cierre' => $cierre,
            'puente' => $this->puente($f),
            'meses' => $porMes,
            'establecimientos' => $this->comparar(
                $this->porEstablecimiento($f, $f['desde'], false),
                $this->porEstablecimiento($f, $f['hasta'], true),
            ),
            'categorias' => $this->comparar(
                $this->porCategoria($f, $f['desde'], false),
                $this->porCategoria($f, $f['hasta'], true),
            ),
        ];
    }

    /**
     * Stock al cierre de cada mes del período, por establecimiento, categoría y tenencia.
     * El último mes se corta en la fecha "hasta". Devuelve [ 'Y-m' => [clave => fila] ].
     */
    public function evolucion(array $f): array
    {
        $mesSql = "DATE_FORMAT(m.fecha, '%Y-%m')";
        $renglones = $this->base($f)
            ->join('establecimientos as e', 'e.id', '=', 'm.establecimiento_id')
            ->join('categorias as c', 'c.id', '=', 'm.categoria_id')
            ->whereDate('m.fecha', '<=', $f['hasta'])
            ->groupByRaw("$mesSql, e.id, e.nombre, c.id, c.nombre, c.grupo, c.orden, t.tenencia")
            ->orderByRaw($mesSql)
            ->selectRaw("$mesSql as mes, e.nombre as establecimiento, c.nombre as categoria, c.grupo, c.orden, t.tenencia, SUM(m.cabezas) as cabezas, SUM(m.kilos) as kilos")
            ->get()
            ->groupBy('mes');

        $meses = [];
        $mes = Carbon::parse($f['desde'])->startOfMonth();
        $ultimo = Carbon::parse($f['hasta'])->startOfMonth();
        while ($mes->lte($ultimo)) {
            $meses[] = $mes->format('Y-m');
            $mes->addMonth();
        }

        // Acumula: lo anterior al primer mes es el saldo de arranque.
        $saldo = [];
        $sumar = function ($r) use (&$saldo) {
            $clave = "{$r->establecimiento}|{$r->categoria}|{$r->tenencia}";
            $saldo[$clave] ??= [
                'establecimiento' => $r->establecimiento, 'categoria' => $r->categoria,
                'grupo' => $r->grupo, 'orden' => (int) $r->orden, 'tenencia' => $r->tenencia,
                'cabezas' => 0, 'kilos' => 0.0,
            ];
            $saldo[$clave]['cabezas'] += (int) $r->cabezas;
            $saldo[$clave]['kilos'] += (float) $r->kilos;
        };
        foreach ($renglones as $m => $filas) {
            if ($m < $meses[0]) {
                $filas->each($sumar);
            }
        }

        $resultado = [];
        foreach ($meses as $m) {
            ($renglones[$m] ?? collect())->each($sumar);
            $resultado[$m] = array_filter($saldo, fn ($s) => $s['cabezas'] !== 0);
        }

        return $resultado;
    }

    /**
     * Puente del período: cuánto sumó o restó cada concepto, en cabezas y en kilos.
     * Inicio + suma de los conceptos = cierre (los traslados internos y los cambios de
     * categoría dan cero en el total; solo aparecen si se filtra un establecimiento).
     */
    private function puente(array $f): array
    {
        $renglones = $this->base($f)
            ->whereDate('m.fecha', '>=', $f['desde'])
            ->whereDate('m.fecha', '<=', $f['hasta'])
            ->groupBy('m.tipo', 'm.subtipo')
            ->selectRaw('m.tipo, m.subtipo, SUM(m.cabezas) as cabezas, SUM(m.kilos) as kilos')
            ->get();

        $puente = [];
        foreach ($renglones as $r) {
            $c = $this->concepto($r->tipo, $r->subtipo);
            $puente[$c] ??= ['cabezas' => 0, 'kilos' => 0.0];
            $puente[$c]['cabezas'] += (int) $r->cabezas;
            $puente[$c]['kilos'] += (float) $r->kilos;
        }

        // Ordenado como CONCEPTOS, sin los que quedaron en cero.
        $ordenado = [];
        foreach (self::CONCEPTOS as $clave => $label) {
            $p = $puente[$clave] ?? null;
            if ($p && ($p['cabezas'] !== 0 || abs($p['kilos']) >= 0.5)) {
                $ordenado[$clave] = $p + ['label' => $label];
            }
        }

        return $ordenado;
    }

    /** En qué concepto del puente cae un renglón del libro. */
    private function concepto(string $tipo, ?string $subtipo): string
    {
        return match ($tipo) {
            'apertura' => 'apertura',
            'ingreso' => in_array($subtipo, ['compra', 'nacimiento', 'hoteleria'], true) ? $subtipo : 'compra',
            'salida' => in_array($subtipo, ['venta_frigorifico', 'venta_consignatario', 'devolucion_hoteleria', 'consumo_propio'], true) ? $subtipo : 'otras_salidas',
            'mortandad' => 'mortandad',
            'pesada' => 'engorde',
            'ajuste' => $subtipo === 'peso' ? 'engorde' : 'ajuste',
            default => 'traslados',   // traslado, division, cambio_categoria
        };
    }

    /** Stock total a una fecha (incluida o no). */
    private function total(array $f, string $fecha, bool $incluida): array
    {
        $r = $this->hasta($this->base($f), $fecha, $incluida)
            ->selectRaw("COALESCE(SUM(m.cabezas), 0) as cabezas, COALESCE(SUM(m.kilos), 0) as kilos,
                COALESCE(SUM(CASE WHEN t.tenencia = 'propia' THEN m.cabezas ELSE 0 END), 0) as propia,
                COALESCE(SUM(CASE WHEN t.tenencia = 'terceros' THEN m.cabezas ELSE 0 END), 0) as terceros")
            ->first();

        return [
            'cabezas' => (int) $r->cabezas,
            'kilos' => (float) $r->kilos,
            'propia' => (int) $r->propia,
            'terceros' => (int) $r->terceros,
            'kg_cabeza' => $r->cabezas > 0 ? $r->kilos / $r->cabezas : null,
        ];
    }

    /** Stock por establecimiento a una fecha, con la superficie de los depósitos ocupados. */
    private function porEstablecimiento(array $f, string $fecha, bool $incluida): array
    {
        // Primero por depósito, para saber cuáles están ocupados y sumar su superficie.
        $depositos = $this->hasta($this->base($f), $fecha, $incluida)
            ->join('establecimientos as e', 'e.id', '=', 'm.establecimiento_id')
            ->join('depositos as d', 'd.id', '=', 'm.deposito_id')
            ->groupBy('e.id', 'e.nombre', 'd.id', 'd.superficie_ha')
            ->havingRaw('SUM(m.cabezas) <> 0')
            ->selectRaw("e.nombre, d.superficie_ha, SUM(m.cabezas) as cabezas, SUM(m.kilos) as kilos,
                SUM(CASE WHEN t.tenencia = 'propia' THEN m.cabezas ELSE 0 END) as propia,
                SUM(CASE WHEN t.tenencia = 'terceros' THEN m.cabezas ELSE 0 END) as terceros")
            ->get();

        $res = [];
        foreach ($depositos as $d) {
            $res[$d->nombre] ??= ['nombre' => $d->nombre, 'cabezas' => 0, 'kilos' => 0.0, 'propia' => 0, 'terceros' => 0, 'superficie' => 0.0];
            $res[$d->nombre]['cabezas'] += (int) $d->cabezas;
            $res[$d->nombre]['kilos'] += (float) $d->kilos;
            $res[$d->nombre]['propia'] += (int) $d->propia;
            $res[$d->nombre]['terceros'] += (int) $d->terceros;
            $res[$d->nombre]['superficie'] += (float) $d->superficie_ha;
        }
        ksort($res);

        return $res;
    }

    /** Stock por categoría a una fecha. */
    private function porCategoria(array $f, string $fecha, bool $incluida): array
    {
        $filas = $this->hasta($this->base($f), $fecha, $incluida)
            ->join('categorias as c', 'c.id', '=', 'm.categoria_id')
            ->groupBy('c.id', 'c.nombre', 'c.grupo', 'c.orden')
            ->havingRaw('SUM(m.cabezas) <> 0')
            ->orderBy('c.orden')->orderBy('c.nombre')
            ->selectRaw('c.nombre, c.grupo, SUM(m.cabezas) as cabezas, SUM(m.kilos) as kilos')
            ->get();

        $res = [];
        foreach ($filas as $c) {
            $res[$c->nombre] = ['nombre' => $c->nombre, 'grupo' => $c->grupo, 'cabezas' => (int) $c->cabezas, 'kilos' => (float) $c->kilos];
        }

        return $res;
    }

    /** Junta el corte al inicio y al cierre: cada fila con su cierre y sus cabezas al inicio. */
    private function comparar(array $inicio, array $cierre): array
    {
        $res = [];
        foreach ($cierre + $inicio as $nombre => $fila) {
            $base = $cierre[$nombre] ?? array_merge($fila, ['cabezas' => 0, 'kilos' => 0.0, 'propia' => 0, 'terceros' => 0]);
            $res[$nombre] = $base + ['cabezas_inicio' => $inicio[$nombre]['cabezas'] ?? 0];
        }

        return array_values($res);
    }

    /** Consulta base del libro, con los filtros de establecimiento y tenencia. */
    private function base(array $f)
    {
        return DB::table('hacienda_movimientos as m')
            ->join('tropas as t', 't.id', '=', 'm.tropa_id')
            ->when(($f['alcance'] ?? null) !== null, fn ($q) => $q->whereIn('m.establecimiento_id', $f['alcance']))
            ->when($f['establecimiento_id'] ?? null, fn ($q, $v) => $q->where('m.establecimiento_id', $v))
            ->when($f['tenencia'] ?? null, fn ($q, $v) => $q->where('t.tenencia', $v));
    }

    /** Hasta una fecha: incluida (stock al cierre de ese día) o no (stock al empezar ese día). */
    private function hasta($q, string $fecha, bool $incluida)
    {
        return $q->whereDate('m.fecha', $incluida ? '<=' : '<', $fecha);
    }
}

<?php

namespace App\Services\Ganaderia;

use App\Models\HaciendaMovimiento;
use App\Models\ProductoSanitario;
use App\Models\Tratamiento;
use App\Models\Tropa;
use App\Support\Ganaderia;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reglas de sanidad: registrar tratamientos, saber si una tropa está en carencia y armar las alertas.
 *
 * Carencia (o período de retiro): los días que tienen que pasar desde que se aplicó un producto
 * hasta que el animal se puede faenar. Si una tropa se dividió, la tropa nueva "hereda" los
 * tratamientos que tenía la original hasta el día de la división.
 *
 * Las alertas NO se guardan: se calculan cada vez que se consultan, así nunca quedan viejas.
 */
class SanidadService
{
    /**
     * Registra un tratamiento.
     * $d: fecha, tipo, producto_sanitario_id, cabezas (vacío = toda la tropa), dosis, unidad, cantidad_total,
     *     via, motivo, responsable, veterinario_id, lote_medicamento, vencimiento_medicamento, dias_carencia,
     *     costo, proxima_fecha, proxima_descripcion, observacion, origen_carga
     */
    public function registrar(Tropa $tropa, array $d, ?int $userId): Tratamiento
    {
        return DB::transaction(function () use ($tropa, $d, $userId) {
            $tratamiento = Tratamiento::create($this->datos($tropa, $d) + [
                'tropa_id' => $tropa->id,
                'tipo' => $d['tipo'],
                'proxima_estado' => ! empty($d['proxima_fecha']) ? 'pendiente' : null,
                'origen_carga' => $d['origen_carga'] ?? 'campo',
                'user_id' => $userId,
            ]);

            // Las "próximas aplicaciones" pendientes del mismo tipo y el mismo producto en esta tropa
            // quedan cumplidas con este tratamiento (un curativo no cumple una desparasitación de rutina).
            Tratamiento::where('tropa_id', $tropa->id)
                ->where('id', '<>', $tratamiento->id)
                ->where('proxima_estado', 'pendiente')
                ->whereDate('fecha', '<=', $d['fecha'])
                ->where('tipo', $d['tipo'])
                ->where(fn ($q) => $tratamiento->producto_sanitario_id
                    ? $q->where('producto_sanitario_id', $tratamiento->producto_sanitario_id)
                    : $q->whereNull('producto_sanitario_id'))
                ->update(['proxima_estado' => 'cumplida', 'proxima_resuelta_por' => $tratamiento->id]);

            return $tratamiento;
        });
    }

    /**
     * Corrige un tratamiento ya cargado (solo el administrador). La tropa no cambia: si se cargó
     * en la tropa equivocada, se elimina y se carga de nuevo. La carencia y las próximas
     * aplicaciones de la tropa se vuelven a calcular. Mismos datos que registrar().
     */
    public function actualizar(Tratamiento $tratamiento, array $d, ?int $userId): Tratamiento
    {
        return DB::transaction(function () use ($tratamiento, $d, $userId) {
            $datos = $this->datos($tratamiento->tropa, $d);

            // La próxima aplicación propia: si se borra, no hay nada pendiente; si se carga o
            // cambia de fecha, vuelve a quedar pendiente (o la cumple otro, ver más abajo).
            // Si sigue igual, conserva su estado (pendiente, hecha o descartada).
            $proximaAntes = $tratamiento->proxima_fecha?->toDateString();
            if (empty($d['proxima_fecha'])) {
                $datos += ['proxima_estado' => null, 'proxima_resuelta_por' => null];
            } elseif ($d['proxima_fecha'] !== $proximaAntes) {
                $datos += ['proxima_estado' => 'pendiente', 'proxima_resuelta_por' => null];
            }

            $tratamiento->update($datos + [
                'tipo' => $d['tipo'],
                'editado_por' => $userId,
                'editado_at' => now(),
            ]);

            $this->recalcularProximas($tratamiento->tropa_id);

            return $tratamiento->refresh();
        });
    }

    /**
     * Vuelve a decidir qué próximas aplicaciones de una tropa están hechas, con la misma regla
     * que al cargar: la cumple un tratamiento cargado después, del mismo tipo y producto, con
     * fecha igual o posterior. Las descartadas a mano siguen descartadas.
     */
    private function recalcularProximas(int $tropaId): void
    {
        $todos = Tratamiento::where('tropa_id', $tropaId)->orderBy('id')->get();

        foreach ($todos->whereNotNull('proxima_fecha')->where('proxima_estado', '!=', 'descartada') as $t) {
            $cumple = $todos->first(fn ($x) => $x->id > $t->id
                && $x->tipo === $t->tipo
                && $x->producto_sanitario_id === $t->producto_sanitario_id
                && $x->fecha->gte($t->fecha));

            $estado = $cumple ? 'cumplida' : 'pendiente';
            if ($t->proxima_estado !== $estado || $t->proxima_resuelta_por !== $cumple?->id) {
                // Sin tocar "editado_at": esto no es una corrección de ese tratamiento
                Tratamiento::whereKey($t->id)->update(['proxima_estado' => $estado, 'proxima_resuelta_por' => $cumple?->id]);
            }
        }
    }

    /**
     * Valida y calcula los datos de un tratamiento: cabezas, dosis, cantidad total y carencia.
     * Lo usan registrar() y actualizar().
     */
    private function datos(Tropa $tropa, array $d): array
    {
        $total = $tropa->cabezas($d['fecha']);
        $cabezas = ! empty($d['cabezas']) ? (int) $d['cabezas'] : $total;

        if ($total <= 0) {
            throw ValidationException::withMessages(['tropa_id' => "La tropa {$tropa->codigo} no tenía hacienda ese día."]);
        }
        if ($cabezas > $total) {
            throw ValidationException::withMessages([
                'cabezas' => "La tropa {$tropa->codigo} tenía {$total} cabezas: no se pueden haber tratado {$cabezas}.",
            ]);
        }
        if (! empty($d['proxima_fecha']) && $d['proxima_fecha'] <= $d['fecha']) {
            throw ValidationException::withMessages(['proxima_fecha' => 'La próxima aplicación tiene que ser posterior a la fecha del tratamiento.']);
        }

        $producto = ! empty($d['producto_sanitario_id']) ? ProductoSanitario::find($d['producto_sanitario_id']) : null;

        // Si no se escribió, la carencia y la unidad salen del producto
        $diasCarencia = isset($d['dias_carencia']) && $d['dias_carencia'] !== '' && $d['dias_carencia'] !== null
            ? (int) $d['dias_carencia']
            : (int) ($producto->dias_carencia ?? 0);
        $unidad = ($d['unidad'] ?? null) ?: ($producto->unidad ?? null);
        $dosis = isset($d['dosis']) && $d['dosis'] !== '' ? (float) $d['dosis'] : null;
        $cantidadTotal = isset($d['cantidad_total']) && $d['cantidad_total'] !== ''
            ? (float) $d['cantidad_total']
            : ($dosis !== null ? round($dosis * $cabezas, 2) : null);

        return [
            'fecha' => $d['fecha'],
            'producto_sanitario_id' => $producto?->id,
            'cabezas' => $cabezas,
            'cabezas_tropa' => $total,
            'dosis' => $dosis,
            'unidad' => $unidad,
            'cantidad_total' => $cantidadTotal,
            'via' => $d['via'] ?? null,
            'motivo' => $d['motivo'] ?? null,
            'responsable' => $d['responsable'] ?? null,
            'veterinario_id' => $d['veterinario_id'] ?? null,
            'lote_medicamento' => $d['lote_medicamento'] ?? null,
            'vencimiento_medicamento' => $d['vencimiento_medicamento'] ?? null,
            'dias_carencia' => $diasCarencia,
            'carencia_hasta' => $diasCarencia > 0 ? Carbon::parse($d['fecha'])->addDays($diasCarencia)->toDateString() : null,
            'costo' => isset($d['costo']) && $d['costo'] !== '' ? (float) $d['costo'] : null,
            'proxima_fecha' => $d['proxima_fecha'] ?? null,
            'proxima_descripcion' => $d['proxima_descripcion'] ?? null,
            'observacion' => $d['observacion'] ?? null,
        ];
    }

    /** Elimina un tratamiento. Las próximas que había dado por cumplidas vuelven a quedar pendientes. */
    public function eliminar(Tratamiento $tratamiento): void
    {
        DB::transaction(function () use ($tratamiento) {
            Tratamiento::where('proxima_resuelta_por', $tratamiento->id)
                ->update(['proxima_estado' => 'pendiente', 'proxima_resuelta_por' => null]);
            $tratamiento->delete();
        });
    }

    /**
     * Tratamientos que "le corresponden" a una tropa: los propios y los de las tropas de las que
     * salió (hasta el día en que se separó). Devuelve una colección con la tropa de origen cargada.
     */
    public function tratamientosDeLaTropa(Tropa $tropa): Collection
    {
        $tratamientos = collect();
        $actual = $tropa;
        $hasta = null;   // en la tropa propia, todos; en las de origen, hasta el día de la división

        for ($nivel = 0; $actual && $nivel < 10; $nivel++) {
            $tratamientos = $tratamientos->merge(
                Tratamiento::with(['producto', 'tropa', 'veterinario', 'user', 'editor'])
                    ->where('tropa_id', $actual->id)
                    ->when($hasta, fn ($q) => $q->whereDate('fecha', '<=', $hasta))
                    ->get()
            );

            // ¿De qué tropa salió? (renglón positivo de una división o cambio de categoría parcial)
            $origen = HaciendaMovimiento::where('tropa_id', $actual->id)
                ->where('cabezas', '>', 0)
                ->whereNotNull('tropa_relacionada_id')
                ->whereIn('tipo', ['division', 'cambio_categoria'])
                ->orderBy('fecha')->orderBy('id')
                ->first();

            $hasta = $origen?->fecha?->toDateString();
            $actual = $origen ? Tropa::find($origen->tropa_relacionada_id) : null;
        }

        return $tratamientos->sortByDesc(fn ($t) => $t->fecha->format('Y-m-d') . str_pad((string) $t->id, 10, '0', STR_PAD_LEFT))->values();
    }

    /**
     * Tratamiento que mantiene a la tropa en carencia a una fecha (el que termina más tarde), o null.
     * Se toma toda la tropa aunque se haya tratado una parte: no se sabe qué animales fueron.
     */
    public function carenciaVigente(Tropa $tropa, ?string $fecha = null): ?Tratamiento
    {
        $fecha ??= Carbon::today()->toDateString();

        return $this->tratamientosDeLaTropa($tropa)
            ->filter(fn ($t) => $t->carencia_hasta && $t->fecha->toDateString() <= $fecha && $t->carencia_hasta->toDateString() >= $fecha)
            ->sortByDesc(fn ($t) => $t->carencia_hasta->toDateString())
            ->first();
    }

    /** Costo sanitario de la tropa (propio y heredado), en pesos. */
    public function costo(Collection $tratamientos): float
    {
        return (float) $tratamientos->sum(fn ($t) => (float) $t->costo);
    }

    // ------------------------------------------------------------------
    //  Alertas
    // ------------------------------------------------------------------

    /**
     * Lista de alertas, de la más urgente a la menos.
     * Cada una: nivel (danger | warning | info), tipo, titulo, detalle, fecha, tropa, tratamiento.
     * $alcance: establecimientos a los que está limitado el usuario (null = todos).
     */
    public function alertas(?array $alcance = null): Collection
    {
        $hoy = Carbon::today();
        $alertas = collect();

        // 1) Próximas aplicaciones vencidas o cercanas
        foreach ($this->proximasPendientes($alcance)->with(['tropa', 'producto'])->get() as $t) {
            $dias = (int) $hoy->diffInDays($t->proxima_fecha, false);
            $alertas->push([
                'nivel' => $dias < 0 ? 'danger' : 'warning',
                'tipo' => 'proxima',
                'titulo' => ($t->proxima_descripcion ?: 'Próxima aplicación: ' . $t->descripcion),
                'detalle' => $dias < 0 ? 'Venció hace ' . abs($dias) . ' ' . (abs($dias) === 1 ? 'día' : 'días')
                    : ($dias === 0 ? 'Es hoy' : 'Faltan ' . $dias . ' ' . ($dias === 1 ? 'día' : 'días')),
                'fecha' => $t->proxima_fecha,
                'tropa' => $t->tropa,
                'tratamiento' => $t,
            ]);
        }

        // 2) Mortandad por encima de lo normal en los últimos días
        foreach ($this->mortandadAlta($alcance) as $m) {
            $alertas->push([
                'nivel' => $m['pct'] >= Ganaderia::ALERTA_MORTANDAD_PCT * 2 ? 'danger' : 'warning',
                'tipo' => 'mortandad',
                'titulo' => 'Mortandad alta',
                'detalle' => "{$m['muertas']} muertes en " . Ganaderia::ALERTA_MORTANDAD_DIAS . ' días (' . number_format($m['pct'], 1, ',', '.') . ' % de la tropa)',
                'fecha' => $m['ultima'],
                'tropa' => $m['tropa'],
                'tratamiento' => null,
            ]);
        }

        // 3) La misma causa de muerte que se repite en un establecimiento
        foreach ($this->causasRepetidas($alcance) as $c) {
            $alertas->push([
                'nivel' => 'warning',
                'tipo' => 'causa',
                'titulo' => 'Causa repetida: ' . $c->causa,
                'detalle' => "{$c->veces} registros con {$c->cabezas} cabezas en {$c->establecimiento}, en los últimos " . Ganaderia::ALERTA_MORTANDAD_DIAS . ' días',
                'fecha' => Carbon::parse($c->ultima),
                'tropa' => null,
                'tratamiento' => null,
            ]);
        }

        // 4) Medicamento aplicado ya vencido (últimos 30 días)
        foreach ($this->medicamentosVencidos($alcance)->with(['tropa', 'producto'])->get() as $t) {
            $alertas->push([
                'nivel' => 'warning',
                'tipo' => 'vencido',
                'titulo' => 'Se aplicó un medicamento vencido: ' . $t->descripcion,
                'detalle' => 'Vencía el ' . $t->vencimiento_medicamento->format('d/m/Y') . ' y se aplicó el ' . $t->fecha->format('d/m/Y'),
                'fecha' => $t->fecha,
                'tropa' => $t->tropa,
                'tratamiento' => $t,
            ]);
        }

        // 5) Tropas en carencia: no se pueden faenar todavía (informativo)
        foreach (Tropa::activas()->when($alcance !== null, fn ($q) => $q->whereIn('establecimiento_id', $alcance))->orderBy('codigo')->get() as $tropa) {
            if ($t = $this->carenciaVigente($tropa)) {
                $alertas->push([
                    'nivel' => 'info',
                    'tipo' => 'carencia',
                    'titulo' => 'En carencia: ' . $t->descripcion,
                    'detalle' => 'No faenar ni vender a frigorífico hasta el ' . $t->carencia_hasta->format('d/m/Y') . ($t->tropa_id !== $tropa->id ? " (tratada como {$t->tropa->codigo})" : ''),
                    'fecha' => $t->carencia_hasta,
                    'tropa' => $tropa,
                    'tratamiento' => $t,
                ]);
            }
        }

        $orden = ['danger' => 0, 'warning' => 1, 'info' => 2];

        return $alertas->sortBy(fn ($a) => $orden[$a['nivel']] . $a['fecha']->format('Ymd'))->values();
    }

    /** Cantidad de alertas que requieren atención (rojas y amarillas), para el menú. */
    public function contador(?array $alcance = null): int
    {
        return $this->proximasPendientes($alcance)->count()
            + $this->mortandadAlta($alcance)->count()
            + $this->causasRepetidas($alcance)->count()
            + $this->medicamentosVencidos($alcance)->count();
    }

    /** Marca una próxima aplicación como descartada (no se va a hacer). */
    public function descartarProxima(Tratamiento $tratamiento): void
    {
        $tratamiento->update(['proxima_estado' => 'descartada']);
    }

    private function proximasPendientes(?array $alcance)
    {
        return Tratamiento::where('proxima_estado', 'pendiente')
            ->whereDate('proxima_fecha', '<=', Carbon::today()->addDays(Ganaderia::ALERTA_DIAS_ANTICIPACION))
            ->whereHas('tropa', fn ($q) => $q->where('estado', 'activa')->when($alcance !== null, fn ($q) => $q->whereIn('establecimiento_id', $alcance)))
            ->orderBy('proxima_fecha');
    }

    private function medicamentosVencidos(?array $alcance)
    {
        return Tratamiento::whereNotNull('vencimiento_medicamento')
            ->whereColumn('vencimiento_medicamento', '<', 'fecha')
            ->whereDate('fecha', '>=', Carbon::today()->subDays(30))
            ->when($alcance !== null, fn ($q) => $q->whereHas('tropa', fn ($t) => $t->whereIn('establecimiento_id', $alcance)))
            ->orderByDesc('fecha');
    }

    /** Tropas activas con muertes recientes por encima del umbral. */
    private function mortandadAlta(?array $alcance): Collection
    {
        $desde = Carbon::today()->subDays(Ganaderia::ALERTA_MORTANDAD_DIAS)->toDateString();

        $muertes = HaciendaMovimiento::query()
            ->selectRaw('tropa_id, -SUM(cabezas) as muertas, MAX(fecha) as ultima')
            ->where('tipo', 'mortandad')
            ->whereDate('fecha', '>=', $desde)
            ->groupBy('tropa_id')
            ->havingRaw('-SUM(cabezas) >= ?', [Ganaderia::ALERTA_MORTANDAD_MIN])
            ->get();

        if ($muertes->isEmpty()) {
            return collect();
        }

        $tropas = Tropa::activas()->whereIn('id', $muertes->pluck('tropa_id'))->when($alcance !== null, fn ($q) => $q->whereIn('establecimiento_id', $alcance))->get()->keyBy('id');

        return $muertes->map(function ($m) use ($tropas) {
            $tropa = $tropas->get($m->tropa_id);
            if (! $tropa) {
                return null;
            }
            // % sobre las cabezas que había al empezar el período (las de hoy + las que murieron)
            $base = $tropa->cabezas() + (int) $m->muertas;
            $pct = $base > 0 ? $m->muertas * 100 / $base : 0;

            return $pct >= Ganaderia::ALERTA_MORTANDAD_PCT
                ? ['tropa' => $tropa, 'muertas' => (int) $m->muertas, 'pct' => $pct, 'ultima' => Carbon::parse($m->ultima)]
                : null;
        })->filter()->values();
    }

    /** Misma causa de muerte, mismo establecimiento, varias veces en el período. */
    private function causasRepetidas(?array $alcance): Collection
    {
        return DB::table('hacienda_movimientos as m')
            ->join('causas_mortandad as c', 'c.id', '=', 'm.causa_mortandad_id')
            ->join('establecimientos as e', 'e.id', '=', 'm.establecimiento_id')
            ->where('m.tipo', 'mortandad')
            ->when($alcance !== null, fn ($q) => $q->whereIn('m.establecimiento_id', $alcance))
            ->whereDate('m.fecha', '>=', Carbon::today()->subDays(Ganaderia::ALERTA_MORTANDAD_DIAS))
            ->groupBy('m.establecimiento_id', 'm.causa_mortandad_id', 'c.nombre', 'e.nombre')
            ->havingRaw('COUNT(*) >= ?', [Ganaderia::ALERTA_CAUSA_REPETIDA])
            ->selectRaw('c.nombre as causa, e.nombre as establecimiento, COUNT(*) as veces, -SUM(m.cabezas) as cabezas, MAX(m.fecha) as ultima')
            ->get();
    }
}

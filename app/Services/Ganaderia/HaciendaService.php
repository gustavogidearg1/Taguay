<?php

namespace App\Services\Ganaderia;

use App\Models\Deposito;
use App\Models\HaciendaMovimiento;
use App\Models\Pesada;
use App\Models\Tropa;
use App\Support\Ganaderia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Reglas de negocio del stock de hacienda.
 *
 * Idea central: NUNCA se edita una cantidad. Cada hecho (ingreso, muerte, venta, traslado...)
 * agrega renglones con signo en hacienda_movimientos, y el stock sale de sumarlos.
 *
 * - Movimientos que cambian el stock total: ingreso (+), apertura (+), mortandad (−), salida (−), ajuste (±).
 * - Pesada: no cambia las cabezas; corrige los kilos de la tropa con el peso real.
 * - Movimientos que NO lo cambian (dos renglones que se compensan, unidos por "grupo"):
 *   traslado, división y cambio de categoría.
 *
 * Regla de kilos: cuando se mueve o sale una parte de la tropa sin pesarla, se usa el
 * peso promedio vigente (kilos = cabezas × promedio).
 */
class HaciendaService
{
    /**
     * Ingreso de hacienda: crea una tropa nueva y su primer movimiento.
     * $d: categoria_id, deposito_id, fecha, cabezas, kilos, subtipo (compra|hoteleria|nacimiento),
     *     tenencia, propietario_id, nombre, vendedor_id, consignatario_id, transportista, patente,
     *     documento_tipo, documento_numero, observacion, origen_carga
     */
    public function ingreso(array $d, ?int $userId, string $tipo = 'ingreso'): Tropa
    {
        return DB::transaction(function () use ($d, $userId, $tipo) {
            $deposito = Deposito::findOrFail($d['deposito_id']);

            $tropa = Tropa::create([
                'codigo' => Tropa::siguienteCodigo(),
                'nombre' => $d['nombre'] ?? null,
                'categoria_id' => $d['categoria_id'],
                'tenencia' => $d['tenencia'] ?? 'propia',
                'propietario_id' => ($d['tenencia'] ?? 'propia') === 'terceros' ? ($d['propietario_id'] ?? null) : null,
                'establecimiento_id' => $deposito->establecimiento_id,
                'deposito_id' => $deposito->id,
                'fecha_alta' => $d['fecha'],
                'origen' => $tipo === 'apertura' ? 'apertura' : ($d['subtipo'] ?? 'compra'),
                'estado' => 'activa',
                'partida_finnegans' => $d['partida_finnegans'] ?? null,
                'observacion' => $d['observacion_tropa'] ?? null,
                'created_by' => $userId,
            ]);

            $this->renglon($tropa, $tipo, (int) $d['cabezas'], (float) ($d['kilos'] ?? 0), $d['fecha'], $userId, $this->precio((float) ($d['kilos'] ?? 0), $d) + [
                'subtipo' => $tipo === 'apertura' ? null : ($d['subtipo'] ?? 'compra'),
                'vendedor_id' => $d['vendedor_id'] ?? null,
                'consignatario_id' => $d['consignatario_id'] ?? null,
                'transportista' => $d['transportista'] ?? null,
                'patente' => $d['patente'] ?? null,
                'documento_tipo' => $d['documento_tipo'] ?? null,
                'documento_numero' => $d['documento_numero'] ?? null,
                'observacion' => $d['observacion'] ?? null,
                'origen_carga' => $d['origen_carga'] ?? 'campo',
            ]);

            return $tropa;
        });
    }

    /** Mortandad: resta cabezas (y sus kilos al peso promedio). */
    public function mortandad(Tropa $tropa, int $cabezas, string $fecha, ?int $causaId, ?string $observacion, ?int $userId, string $origen = 'campo'): HaciendaMovimiento
    {
        return DB::transaction(function () use ($tropa, $cabezas, $fecha, $causaId, $observacion, $userId, $origen) {
            $this->validarDisponible($tropa, $cabezas);
            $kilos = $this->kilosEstimados($tropa, $cabezas, $tropa->cabezas());

            $mov = $this->renglon($tropa, 'mortandad', -$cabezas, -$kilos, $fecha, $userId, [
                'causa_mortandad_id' => $causaId,
                'observacion' => $observacion,
                'origen_carga' => $origen,
            ]);

            $this->actualizarEstado($tropa);
            return $mov;
        });
    }

    /**
     * Salida / venta: resta cabezas. Si se informan los kilos reales (pesada de carga) se usan;
     * si no, se estiman con el peso promedio.
     */
    public function salida(Tropa $tropa, array $d, ?int $userId): HaciendaMovimiento
    {
        return DB::transaction(function () use ($tropa, $d, $userId) {
            $cabezas = (int) $d['cabezas'];
            $this->validarDisponible($tropa, $cabezas);

            $total = $tropa->cabezas();
            $grupo = null;

            if (! empty($d['kilos'])) {
                // Hay pesada real: ese peso "manda". Antes de la salida se corrige el peso de la tropa
                // con un ajuste (lo que engordó o perdió respecto de los libros), así nunca quedan
                // kilos sueltos en una tropa sin cabezas.
                $kilos = (float) $d['kilos'];
                $diferencia = round(($kilos / $cabezas) * $total - $tropa->kilos(), 2);

                if (abs($diferencia) >= 0.01) {
                    $grupo = (string) Str::uuid();
                    $this->renglon($tropa, 'ajuste', 0, $diferencia, $d['fecha'], $userId, [
                        'grupo' => $grupo,
                        'subtipo' => 'peso',
                        'observacion' => 'Ajuste de peso por la pesada de la salida (' . number_format($kilos / $cabezas, 1, ',', '.') . ' kg por cabeza).',
                        'origen_carga' => $d['origen_carga'] ?? 'campo',
                    ]);
                }
            } else {
                $kilos = $this->kilosEstimados($tropa, $cabezas, $total);
            }

            $mov = $this->renglon($tropa, 'salida', -$cabezas, -$kilos, $d['fecha'], $userId, $this->precio($kilos, $d) + [
                'grupo' => $grupo,
                'subtipo' => $d['subtipo'] ?? null,
                'cliente_id' => $d['cliente_id'] ?? null,
                'consignatario_id' => $d['consignatario_id'] ?? null,
                'transportista' => $d['transportista'] ?? null,
                'patente' => $d['patente'] ?? null,
                'destino' => $d['destino'] ?? null,
                'documento_tipo' => $d['documento_tipo'] ?? null,
                'documento_numero' => $d['documento_numero'] ?? null,
                'observacion' => $d['observacion'] ?? null,
                'origen_carga' => $d['origen_carga'] ?? 'campo',
            ]);

            // La pesada de carga también es un peso real: queda registrada para calcular la GMD
            if (! empty($d['kilos'])) {
                Pesada::create([
                    'tropa_id' => $tropa->id,
                    'movimiento_id' => $mov->id,
                    'fecha' => $d['fecha'],
                    'tipo' => 'carga',
                    'cabezas_pesadas' => $cabezas,
                    'kilos_balanza' => $kilos,
                    'kilos_netos' => $kilos,
                    'peso_promedio' => round($kilos / $cabezas, 2),
                    'cabezas_tropa' => $total,
                    'origen_carga' => $d['origen_carga'] ?? 'campo',
                    'user_id' => $userId,
                ]);
            }

            $this->actualizarEstado($tropa);
            return $mov;
        });
    }

    /**
     * Pesada de control: se pesa una muestra (o toda la tropa) y su promedio pasa a ser el peso
     * de la tropa. En el libro queda un renglón "pesada" sin cabezas, con los kilos que la tropa
     * ganó o perdió respecto de lo que figuraba.
     * $d: fecha, cabezas (pesadas), kilos (de balanza), desbaste_pct, observacion, origen_carga
     */
    public function pesada(Tropa $tropa, array $d, ?int $userId): Pesada
    {
        return DB::transaction(function () use ($tropa, $d, $userId) {
            $total = $tropa->cabezas();
            $pesadas = (int) $d['cabezas'];

            if ($total <= 0) {
                throw ValidationException::withMessages(['tropa_id' => "La tropa {$tropa->codigo} no tiene hacienda."]);
            }
            if ($pesadas > $total) {
                throw ValidationException::withMessages([
                    'cabezas' => "La tropa {$tropa->codigo} tiene {$total} cabezas: no se pueden haber pesado {$pesadas}.",
                ]);
            }

            // Las pesadas se comparan en orden: no puede cargarse una anterior a lo último que le pasó a la tropa
            $ultima = $tropa->movimientos()->max('fecha');
            if ($ultima && $d['fecha'] < substr((string) $ultima, 0, 10)) {
                throw ValidationException::withMessages([
                    'fecha' => 'La pesada no puede ser anterior al último movimiento de la tropa (' . date('d/m/Y', strtotime($ultima)) . ').',
                ]);
            }

            $balanza = (float) $d['kilos'];
            $desbaste = isset($d['desbaste_pct']) && $d['desbaste_pct'] !== '' ? (float) $d['desbaste_pct'] : null;
            $netos = round($balanza * (1 - ($desbaste ?? 0) / 100), 2);
            $promedio = round($netos / $pesadas, 2);

            // Lo que cambia el peso de TODA la tropa al aplicarle el promedio de la muestra
            $diferencia = round($promedio * $total - $tropa->kilos(), 2);

            $mov = $this->renglon($tropa, 'pesada', 0, $diferencia, $d['fecha'], $userId, [
                'observacion' => $d['observacion'] ?? null,
                'origen_carga' => $d['origen_carga'] ?? 'campo',
            ]);

            return Pesada::create([
                'tropa_id' => $tropa->id,
                'movimiento_id' => $mov->id,
                'fecha' => $d['fecha'],
                'tipo' => 'control',
                'cabezas_pesadas' => $pesadas,
                'kilos_balanza' => $balanza,
                'desbaste_pct' => $desbaste,
                'kilos_netos' => $netos,
                'peso_promedio' => $promedio,
                'cabezas_tropa' => $total,
                'observacion' => $d['observacion'] ?? null,
                'origen_carga' => $d['origen_carga'] ?? 'campo',
                'user_id' => $userId,
            ]);
        });
    }

    /**
     * Corrige una pesada ya cargada (solo el administrador): fecha, cabezas pesadas, kilos de
     * balanza, desbaste y observación.
     *
     * - La fecha tiene que quedar entre el movimiento anterior y el siguiente de la tropa.
     * - Los kilos de la tropa se recalculan. Si después hubo otras pesadas, la siguiente se
     *   compensa (su promedio no cambia). Si hubo otros movimientos (mortandad, traslado, venta...),
     *   esos se calcularon con el peso de esta pesada: los pesos ya no se pueden corregir,
     *   solo la fecha y la observación.
     */
    public function actualizarPesada(Pesada $pesada, array $d, ?int $userId): Pesada
    {
        return DB::transaction(function () use ($pesada, $d, $userId) {
            $mov = $pesada->movimiento;
            $tropa = $pesada->tropa;
            $anteriores = HaciendaMovimiento::where('tropa_id', $tropa->id)->where('id', '<', $mov->id);
            $posteriores = HaciendaMovimiento::where('tropa_id', $tropa->id)->where('id', '>', $mov->id)->orderBy('id')->get();

            // Fecha: entre el movimiento anterior y el siguiente, para no desordenar el historial
            $desde = (clone $anteriores)->max('fecha');
            $hasta = $posteriores->min('fecha');
            if ($desde && $d['fecha'] < substr((string) $desde, 0, 10)) {
                throw ValidationException::withMessages(['fecha' => 'La pesada no puede ser anterior al movimiento previo de la tropa (' . date('d/m/Y', strtotime($desde)) . ').']);
            }
            if ($hasta && $d['fecha'] > substr((string) $hasta, 0, 10)) {
                throw ValidationException::withMessages(['fecha' => 'La pesada no puede ser posterior al movimiento siguiente de la tropa (' . date('d/m/Y', strtotime($hasta)) . ').']);
            }

            $total = (int) (clone $anteriores)->sum('cabezas');   // cabezas de la tropa al pesar
            $pesadas = (int) $d['cabezas'];
            if ($pesadas > $total) {
                throw ValidationException::withMessages(['cabezas' => "La tropa {$tropa->codigo} tenía {$total} cabezas: no se pueden haber pesado {$pesadas}."]);
            }

            $balanza = (float) $d['kilos'];
            $desbaste = isset($d['desbaste_pct']) && $d['desbaste_pct'] !== '' && $d['desbaste_pct'] !== null ? (float) $d['desbaste_pct'] : null;
            $netos = round($balanza * (1 - ($desbaste ?? 0) / 100), 2);
            $promedio = round($netos / $pesadas, 2);

            $cambiaPeso = $pesadas !== (int) $pesada->cabezas_pesadas
                || abs($balanza - (float) $pesada->kilos_balanza) > 0.001
                || abs(($desbaste ?? 0) - (float) ($pesada->desbaste_pct ?? 0)) > 0.001;

            if ($cambiaPeso) {
                $otros = $posteriores->where('tipo', '!=', 'pesada');
                if ($otros->isNotEmpty()) {
                    $primero = $otros->first();
                    throw ValidationException::withMessages(['kilos' => 'Después de esta pesada hubo otros movimientos (' . (Ganaderia::TIPOS[$primero->tipo] ?? $primero->tipo) . ' del ' . date('d/m/Y', strtotime($primero->fecha)) . ') que se calcularon con este peso. Solo se pueden corregir la fecha y la observación; para cambiar los kilos hay que eliminar primero esos movimientos.']);
                }

                // Lo que cambia el peso de toda la tropa respecto de lo que tenía antes de pesar
                $diferencia = round($promedio * $total - (float) (clone $anteriores)->sum('kilos'), 2);
                $delta = round($diferencia - (float) $mov->kilos, 2);
                $mov->kilos = $diferencia;

                // La pesada siguiente partía de este peso: se compensa para que su promedio no cambie
                if ($delta != 0.0 && ($siguiente = $posteriores->first())) {
                    $siguiente->update(['kilos' => round((float) $siguiente->kilos - $delta, 2)]);
                }
            }

            $mov->fecha = $d['fecha'];
            $mov->observacion = $d['observacion'] ?? null;
            $mov->save();

            $pesada->update([
                'fecha' => $d['fecha'],
                'cabezas_pesadas' => $pesadas,
                'kilos_balanza' => $balanza,
                'desbaste_pct' => $desbaste,
                'kilos_netos' => $netos,
                'peso_promedio' => $promedio,
                'cabezas_tropa' => $total,
                'observacion' => $d['observacion'] ?? null,
                'editado_por' => $userId,
                'editado_at' => now(),
            ]);

            return $pesada->refresh();
        });
    }

    /** Ajuste: corrige cabezas y/o kilos (con signo). El motivo es obligatorio. */
    public function ajuste(Tropa $tropa, int $cabezas, float $kilos, string $fecha, string $motivo, ?int $userId, string $origen = 'administracion'): HaciendaMovimiento
    {
        return DB::transaction(function () use ($tropa, $cabezas, $kilos, $fecha, $motivo, $userId, $origen) {
            if ($cabezas < 0) {
                $this->validarDisponible($tropa, abs($cabezas));
            }

            $mov = $this->renglon($tropa, 'ajuste', $cabezas, $kilos, $fecha, $userId, [
                'observacion' => $motivo,
                'origen_carga' => $origen,
            ]);

            $this->actualizarEstado($tropa);
            return $mov;
        });
    }

    /**
     * Traslado a otro depósito.
     * - Toda la tropa: se mueve la misma tropa (dos renglones que se compensan).
     * - Una parte: se DIVIDE; los animales que se van forman una tropa nueva en el destino.
     * Devuelve la tropa que quedó en el destino.
     */
    public function trasladar(Tropa $tropa, int $depositoDestinoId, ?int $cabezas, string $fecha, ?string $observacion, ?int $userId, string $origen = 'campo'): Tropa
    {
        return DB::transaction(function () use ($tropa, $depositoDestinoId, $cabezas, $fecha, $observacion, $userId, $origen) {
            $destino = Deposito::findOrFail($depositoDestinoId);
            $total = $tropa->cabezas();
            $cabezas = $cabezas ?: $total;

            if ($destino->id === $tropa->deposito_id) {
                throw ValidationException::withMessages(['deposito_destino_id' => 'La tropa ya está en ese depósito.']);
            }
            $this->validarDisponible($tropa, $cabezas);

            $kilos = $this->kilosEstimados($tropa, $cabezas, $total);
            $grupo = (string) Str::uuid();
            $extra = ['grupo' => $grupo, 'observacion' => $observacion, 'origen_carga' => $origen];

            if ($cabezas === $total) {
                // Toda la tropa: sale del depósito actual y entra al nuevo
                $this->renglon($tropa, 'traslado', -$cabezas, -$kilos, $fecha, $userId, $extra);
                $tropa->update(['establecimiento_id' => $destino->establecimiento_id, 'deposito_id' => $destino->id, 'updated_by' => $userId]);
                $this->renglon($tropa, 'traslado', $cabezas, $kilos, $fecha, $userId, $extra);

                return $tropa;
            }

            // Una parte: división
            $nueva = $this->tropaHija($tropa, $fecha, $userId, ['establecimiento_id' => $destino->establecimiento_id, 'deposito_id' => $destino->id]);

            $this->renglon($tropa, 'division', -$cabezas, -$kilos, $fecha, $userId, $extra + ['tropa_relacionada_id' => $nueva->id]);
            $this->renglon($nueva, 'division', $cabezas, $kilos, $fecha, $userId, $extra + ['tropa_relacionada_id' => $tropa->id]);

            return $nueva;
        });
    }

    /**
     * Cambio de categoría (por ejemplo, Ternero → Novillito).
     * - Toda la tropa: cambia la categoría de la tropa.
     * - Una parte: esos animales pasan a una tropa nueva con la categoría nueva, en el mismo depósito.
     */
    public function cambiarCategoria(Tropa $tropa, int $categoriaNuevaId, ?int $cabezas, string $fecha, ?string $observacion, ?int $userId, string $origen = 'campo'): Tropa
    {
        return DB::transaction(function () use ($tropa, $categoriaNuevaId, $cabezas, $fecha, $observacion, $userId, $origen) {
            $total = $tropa->cabezas();
            $cabezas = $cabezas ?: $total;

            if ($categoriaNuevaId === (int) $tropa->categoria_id) {
                throw ValidationException::withMessages(['categoria_nueva_id' => 'La tropa ya es de esa categoría.']);
            }
            $this->validarDisponible($tropa, $cabezas);

            $kilos = $this->kilosEstimados($tropa, $cabezas, $total);
            $grupo = (string) Str::uuid();
            $extra = ['grupo' => $grupo, 'observacion' => $observacion, 'origen_carga' => $origen];

            if ($cabezas === $total) {
                $this->renglon($tropa, 'cambio_categoria', -$cabezas, -$kilos, $fecha, $userId, $extra);
                $tropa->update(['categoria_id' => $categoriaNuevaId, 'updated_by' => $userId]);
                $this->renglon($tropa, 'cambio_categoria', $cabezas, $kilos, $fecha, $userId, $extra);

                return $tropa;
            }

            $nueva = $this->tropaHija($tropa, $fecha, $userId, ['categoria_id' => $categoriaNuevaId]);

            $this->renglon($tropa, 'cambio_categoria', -$cabezas, -$kilos, $fecha, $userId, $extra + ['tropa_relacionada_id' => $nueva->id]);
            $this->renglon($nueva, 'cambio_categoria', $cabezas, $kilos, $fecha, $userId, $extra + ['tropa_relacionada_id' => $tropa->id]);

            return $nueva;
        });
    }

    /**
     * Elimina un movimiento (y su renglón compañero si es de dos renglones).
     * Solo se permite si es lo ÚLTIMO que le pasó a la(s) tropa(s) involucrada(s):
     * así nunca queda un historial inconsistente.
     */
    public function eliminar(HaciendaMovimiento $mov): void
    {
        DB::transaction(function () use ($mov) {
            $renglones = $mov->grupo
                ? HaciendaMovimiento::where('grupo', $mov->grupo)->orderBy('id')->get()
                : collect([$mov]);

            foreach ($renglones->groupBy('tropa_id') as $tropaId => $delaTropa) {
                $hayPosteriores = HaciendaMovimiento::where('tropa_id', $tropaId)
                    ->where('id', '>', $delaTropa->max('id'))
                    ->exists();

                if ($hayPosteriores) {
                    throw ValidationException::withMessages([
                        'movimiento' => 'No se puede eliminar: la tropa tiene movimientos posteriores. Eliminá primero los más recientes.',
                    ]);
                }
            }

            $tropas = Tropa::whereIn('id', $renglones->pluck('tropa_id')->unique())->get()->keyBy('id');

            // Si el movimiento es de dos renglones sobre la MISMA tropa, hay que volver al estado anterior
            if ($mov->grupo && $tropas->count() === 1) {
                $tropa = $tropas->first();
                $salida = $renglones->firstWhere('cabezas', '<', 0);
                if ($salida && $mov->tipo === 'traslado') {
                    $tropa->update(['establecimiento_id' => $salida->establecimiento_id, 'deposito_id' => $salida->deposito_id]);
                }
                if ($salida && $mov->tipo === 'cambio_categoria') {
                    $tropa->update(['categoria_id' => $salida->categoria_id]);
                }
            }

            HaciendaMovimiento::whereIn('id', $renglones->pluck('id'))->delete();

            foreach ($tropas as $tropa) {
                // Tropa que quedó sin ningún movimiento (ingreso eliminado o tropa hija de una división): se borra
                if (! $tropa->movimientos()->exists()) {
                    $tropa->delete();
                    continue;
                }
                $this->actualizarEstado($tropa);
            }
        });
    }

    /** Renglones de un movimiento: los dos de un traslado, división o cambio de categoría, o uno solo. */
    public function renglonesDe(HaciendaMovimiento $mov)
    {
        return $mov->grupo
            ? HaciendaMovimiento::where('grupo', $mov->grupo)->orderBy('id')->get()
            : $mov->newCollection([$mov]);
    }

    /** Se puede anular (eliminar) si es lo último que le pasó a cada tropa involucrada. */
    public function puedeAnular(HaciendaMovimiento $mov): bool
    {
        foreach ($this->renglonesDe($mov)->groupBy('tropa_id') as $tropaId => $delaTropa) {
            if (HaciendaMovimiento::where('tropa_id', $tropaId)->where('id', '>', $delaTropa->max('id'))->exists()) {
                return false;
            }
        }

        return true;
    }

    /**
     * Las cabezas y los kilos solo se corrigen en un ingreso, apertura, mortandad o ajuste,
     * y si es lo último que le pasó a la tropa: lo que vino después se calculó con esas cantidades.
     */
    public function cantidadesEditables(HaciendaMovimiento $mov): bool
    {
        return ! $mov->grupo
            && in_array($mov->tipo, ['ingreso', 'apertura', 'mortandad', 'ajuste'], true)
            && $this->puedeAnular($mov);
    }

    /**
     * Corrige un movimiento (solo el administrador). Siempre: fecha y observación.
     * Según el tipo: documentación (transporte, documento, organizaciones), precio, causa de muerte,
     * tipo de salida y, si es lo último de la tropa, las cabezas y los kilos.
     * Las pesadas de control se corrigen con actualizarPesada().
     */
    public function actualizarMovimiento(HaciendaMovimiento $mov, array $d, ?int $userId): HaciendaMovimiento
    {
        return DB::transaction(function () use ($mov, $d, $userId) {
            // El renglón que se edita es el mismo objeto dentro de la lista
            $renglones = $this->renglonesDe($mov)->map(fn ($r) => $r->id === $mov->id ? $mov : $r);
            $fecha = $d['fecha'];

            // 1) Fecha: entre el movimiento anterior y el siguiente de cada tropa involucrada
            foreach ($renglones->groupBy('tropa_id') as $tropaId => $delaTropa) {
                $tropa = Tropa::find($tropaId);
                $desde = HaciendaMovimiento::where('tropa_id', $tropaId)->where('id', '<', $delaTropa->min('id'))->max('fecha');
                $hasta = HaciendaMovimiento::where('tropa_id', $tropaId)->where('id', '>', $delaTropa->max('id'))->min('fecha');
                if ($desde && $fecha < substr((string) $desde, 0, 10)) {
                    throw ValidationException::withMessages(['fecha' => "La fecha no puede ser anterior al movimiento previo de la tropa {$tropa->codigo} (" . date('d/m/Y', strtotime($desde)) . ').']);
                }
                if ($hasta && $fecha > substr((string) $hasta, 0, 10)) {
                    throw ValidationException::withMessages(['fecha' => "La fecha no puede ser posterior al movimiento siguiente de la tropa {$tropa->codigo} (" . date('d/m/Y', strtotime($hasta)) . ').']);
                }

                // Si es el alta de la tropa (ingreso, apertura o la tropa nueva de una división),
                // no puede quedar después de un tratamiento o una entrega de alimento ya cargados.
                if (! $desde) {
                    $primero = collect([
                        DB::table('tratamientos')->where('tropa_id', $tropaId)->min('fecha'),
                        DB::table('alimentaciones')->where('tropa_id', $tropaId)->min('fecha'),
                    ])->filter()->min();
                    if ($primero && $fecha > substr((string) $primero, 0, 10)) {
                        throw ValidationException::withMessages(['fecha' => "La tropa {$tropa->codigo} ya tiene sanidad o alimentación cargada desde el " . date('d/m/Y', strtotime($primero)) . ': el alta no puede ser posterior.']);
                    }
                    $tropa->update(['fecha_alta' => $fecha, 'updated_by' => $userId]);
                }
            }

            foreach ($renglones as $r) {
                $r->fecha = $fecha;
                if (! ($r->tipo === 'ajuste' && $r->subtipo === 'peso')) {   // el ajuste automático de peso conserva su texto
                    $r->observacion = $d['observacion'] ?? null;
                }
                $r->updated_by = $userId;
            }

            // 2) Cabezas y kilos (solo si es lo último de la tropa)
            if ($this->cantidadesEditables($mov) && array_key_exists('cabezas', $d)) {
                $previos = HaciendaMovimiento::where('tropa_id', $mov->tropa_id)->where('id', '<', $mov->id);
                $cabPrev = (int) (clone $previos)->sum('cabezas');
                $kgPrev = (float) (clone $previos)->sum('kilos');
                $codigo = $mov->tropa->codigo;

                switch ($mov->tipo) {
                    case 'ingreso':
                    case 'apertura':
                        $mov->cabezas = (int) $d['cabezas'];
                        $mov->kilos = (float) ($d['kilos'] ?? 0);
                        break;
                    case 'mortandad':
                        $cab = (int) $d['cabezas'];
                        if ($cab > $cabPrev) {
                            throw ValidationException::withMessages(['cabezas' => "La tropa {$codigo} tenía {$cabPrev} cabezas: no pueden haber muerto {$cab}."]);
                        }
                        $mov->cabezas = -$cab;
                        $mov->kilos = -($cab === $cabPrev ? $kgPrev : round($cab * ($cabPrev > 0 ? $kgPrev / $cabPrev : 0), 2));
                        break;
                    case 'ajuste':
                        $cab = (int) ($d['cabezas'] ?? 0);
                        $kg = (float) ($d['kilos'] ?? 0);
                        if ($cab === 0 && $kg == 0.0) {
                            throw ValidationException::withMessages(['cabezas' => 'Indicá cuántas cabezas o kilos hay que sumar o restar.']);
                        }
                        if ($cabPrev + $cab < 0) {
                            throw ValidationException::withMessages(['cabezas' => "La tropa {$codigo} tenía {$cabPrev} cabezas: no se le pueden restar " . abs($cab) . '.']);
                        }
                        $mov->cabezas = $cab;
                        $mov->kilos = $kg;
                        break;
                }
            }

            // 3) Datos según el tipo
            $texto = fn ($k) => isset($d[$k]) && trim((string) $d[$k]) !== '' ? trim((string) $d[$k]) : null;
            if (in_array($mov->tipo, ['ingreso', 'apertura', 'salida'], true)) {
                foreach (['transportista', 'documento_tipo', 'documento_numero'] as $k) {
                    $mov->{$k} = $texto($k);
                }
                $mov->patente = $texto('patente') ? mb_strtoupper($texto('patente')) : null;
                $mov->consignatario_id = $d['consignatario_id'] ?? null;
            }
            if (in_array($mov->tipo, ['ingreso', 'apertura'], true)) {
                $mov->vendedor_id = $d['vendedor_id'] ?? null;
            }
            if ($mov->tipo === 'salida') {
                $mov->subtipo = $d['subtipo'] ?? $mov->subtipo;
                $mov->cliente_id = $d['cliente_id'] ?? null;
                $mov->destino = $texto('destino');
            }
            if ($mov->tipo === 'mortandad' && ! empty($d['causa_mortandad_id'])) {
                $mov->causa_mortandad_id = $d['causa_mortandad_id'];
            }

            // Precio: compra (ingreso de compra o apertura) o venta (a frigorífico o consignatario)
            $conPrecio = $mov->tipo === 'apertura'
                || ($mov->tipo === 'ingreso' && in_array($mov->subtipo, Ganaderia::INGRESOS_CON_PRECIO, true))
                || ($mov->tipo === 'salida' && in_array($mov->subtipo, Ganaderia::SALIDAS_CON_PRECIO, true));
            if ($conPrecio) {
                $mov->fill($this->precio(abs((float) $mov->kilos), $d));
            } elseif ($mov->tipo === 'salida') {
                $mov->fill(['precio_kg' => null, 'importe' => null]);   // devolución y consumo no tienen precio
            }

            // Guarda los renglones (el que se edita lleva todos los cambios)
            $renglones->each->save();

            // La pesada de carga de una venta acompaña la fecha
            Pesada::whereIn('movimiento_id', $renglones->pluck('id'))->update(['fecha' => $fecha]);

            foreach (Tropa::whereIn('id', $renglones->pluck('tropa_id')->unique())->get() as $tropa) {
                $this->actualizarEstado($tropa);
            }

            return $mov->refresh();
        });
    }

    // ------------------------------------------------------------------
    //  Ayudantes
    // ------------------------------------------------------------------

    /** Agrega un renglón al libro, en la ubicación y categoría ACTUALES de la tropa. */
    /**
     * Completa o corrige el precio de una compra (ingreso o apertura) o de una venta (salida).
     * Se carga el precio por kilo o el importe total: el otro se calcula con los kilos del movimiento.
     */
    public function actualizarPrecio(HaciendaMovimiento $mov, array $d): HaciendaMovimiento
    {
        $mov->update($this->precio(abs((float) $mov->kilos), $d) + (isset($d['updated_by']) ? ['updated_by' => $d['updated_by']] : []));

        return $mov;
    }

    /**
     * Precio por kilo e importe de una compra o venta. Si viene el importe total, manda el importe
     * (es lo que dice la factura); si viene solo el precio por kilo, el importe = precio × kilos.
     */
    private function precio(float $kilos, array $d): array
    {
        $importe = isset($d['importe']) && $d['importe'] !== '' ? (float) $d['importe'] : null;
        $precioKg = isset($d['precio_kg']) && $d['precio_kg'] !== '' ? (float) $d['precio_kg'] : null;

        if ($importe !== null) {
            $precioKg = $kilos > 0 ? round($importe / $kilos, 2) : $precioKg;
        } elseif ($precioKg !== null && $kilos > 0) {
            $importe = round($precioKg * $kilos, 2);
        }

        return ['precio_kg' => $precioKg, 'importe' => $importe];
    }

    private function renglon(Tropa $tropa, string $tipo, int $cabezas, float $kilos, string $fecha, ?int $userId, array $extra = []): HaciendaMovimiento
    {
        return HaciendaMovimiento::create(array_merge([
            'tropa_id' => $tropa->id,
            'tipo' => $tipo,
            'fecha' => $fecha,
            'cabezas' => $cabezas,
            'kilos' => $kilos,
            'categoria_id' => $tropa->categoria_id,
            'establecimiento_id' => $tropa->establecimiento_id,
            'deposito_id' => $tropa->deposito_id,
            'user_id' => $userId,
        ], $extra));
    }

    /**
     * Kilos que representan N cabezas al peso promedio vigente.
     * Si se va toda la tropa, se llevan todos los kilos (sin dejar centavos por redondeo).
     */
    private function kilosEstimados(Tropa $tropa, int $cabezas, int $total): float
    {
        return $cabezas === $total ? $tropa->kilos() : round($cabezas * $tropa->pesoPromedio(), 2);
    }

    /** Tropa nueva que nace de otra (división o cambio de categoría parcial). */
    private function tropaHija(Tropa $origen, string $fecha, ?int $userId, array $cambios): Tropa
    {
        return Tropa::create(array_merge([
            'codigo' => Tropa::siguienteCodigo(),
            'nombre' => null,
            'categoria_id' => $origen->categoria_id,
            'tenencia' => $origen->tenencia,
            'propietario_id' => $origen->propietario_id,
            'establecimiento_id' => $origen->establecimiento_id,
            'deposito_id' => $origen->deposito_id,
            'fecha_alta' => $fecha,
            'origen' => 'division',
            'estado' => 'activa',
            'partida_finnegans' => $origen->partida_finnegans,
            'observacion' => "Se formó a partir de la tropa {$origen->codigo}.",
            'created_by' => $userId,
        ], $cambios));
    }

    private function validarDisponible(Tropa $tropa, int $cabezas): void
    {
        $disponibles = $tropa->cabezas();

        if ($cabezas <= 0) {
            throw ValidationException::withMessages(['cabezas' => 'La cantidad de cabezas tiene que ser mayor a cero.']);
        }
        if ($cabezas > $disponibles) {
            throw ValidationException::withMessages([
                'cabezas' => "La tropa {$tropa->codigo} tiene {$disponibles} cabezas: no se pueden mover {$cabezas}.",
            ]);
        }
    }

    /** Una tropa sin cabezas queda "cerrada" (deja de aparecer en las listas de carga). */
    private function actualizarEstado(Tropa $tropa): void
    {
        $estado = $tropa->cabezas() > 0 ? 'activa' : 'cerrada';
        if ($tropa->estado !== $estado) {
            $tropa->update(['estado' => $estado]);
        }
    }
}

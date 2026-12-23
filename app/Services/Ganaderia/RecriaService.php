<?php

namespace App\Services\Ganaderia;

use App\Models\Categoria;
use App\Models\HaciendaMovimiento;
use App\Models\Tropa;
use App\Support\Ganaderia;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Informe de recría: para cada tropa que estuvo (o está) en una categoría de recría,
 * arma la etapa: cuándo entró, cuándo salió, cuánto engordó y cuánto costó.
 *
 * No necesita datos nuevos: cada renglón del libro de hacienda guarda la categoría que tenía
 * la tropa ese día, así que la entrada y la salida salen de los cambios de categoría.
 *
 * Reglas:
 * - Entrada: el primer renglón positivo de la tropa en una categoría de recría (un ingreso o
 *   una apertura en esa categoría, o un cambio de categoría que la lleva a recría).
 * - Si la tropa nació de otra que ya estaba en recría (división o traslado de una parte),
 *   la etapa empieza cuando empezó en la de origen, con el peso de ese momento, y trae su parte
 *   del costo de esos días (cabezas que se separaron ÷ cabezas que había).
 * - Salida: un cambio de categoría de toda la tropa a una que no es de recría, o que la tropa
 *   se quede sin cabezas (venta, mortandad...). Si no, sigue en recría hasta hoy.
 * - El peso es el del libro: el de entrada y salida, y las pesadas, que lo corrigen.
 *   Si en la etapa no hubo pesadas, no se puede calcular la ganancia de peso.
 * - La GMD se mide entre pesos reales (el último antes de entrar y la última pesada de la etapa),
 *   igual que en la ficha: los días sin pesar después de la última pesada no la bajan.
 */
class RecriaService
{
    /** Tropas ya consultadas (una tropa nacida de otra consulta a la de origen). */
    private array $tropas = [];

    /** Etapas ya calculadas, por tropa. */
    private array $etapas = [];

    /** Categorías que se consideran de recría por defecto: las que dicen "recría" en el nombre. */
    public function categoriasPorDefecto(): array
    {
        return Categoria::all()
            ->filter(fn ($c) => str_contains(mb_strtolower($this->sinTildes($c->nombre)), 'recria'))
            ->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
    }

    /**
     * Etapas de recría de las tropas dadas (las que nunca estuvieron en recría no aparecen).
     *
     * @param  Collection<Tropa>  $tropas
     * @param  int[]  $categorias  ids de las categorías de recría
     */
    public function etapas(Collection $tropas, array $categorias): Collection
    {
        foreach ($tropas as $t) {
            $this->tropas[$t->id] = $t;
        }

        return $tropas->map(fn (Tropa $t) => $this->etapa($t, $categorias))->filter()->values();
    }

    /** Etapa de recría de una tropa, o null si nunca estuvo en recría. */
    public function etapa(Tropa $tropa, array $categorias, int $nivel = 0): ?array
    {
        $clave = $tropa->id . ':' . implode(',', $categorias);
        if (array_key_exists($clave, $this->etapas)) {
            return $this->etapas[$clave];
        }

        $movs = $this->movimientos($tropa);
        $enRecria = fn ($m) => in_array((int) $m->categoria_id, $categorias, true);

        // 1. Entrada: el primer renglón positivo en una categoría de recría
        $iEntrada = $movs->search(fn ($m) => $m->cabezas > 0 && $enRecria($m));
        if ($iEntrada === false) {
            return $this->etapas[$clave] = null;
        }
        $entrada = $movs[$iEntrada];

        // Renglones que traen un peso real: el de compra o saldo inicial, las pesadas y el ajuste
        // de peso automático de una venta con balanza. La GMD se mide entre esos pesos.
        $esPeso = fn ($m) => in_array($m->tipo, ['ingreso', 'apertura', 'pesada'], true) || ($m->tipo === 'ajuste' && $m->subtipo === 'peso');
        $pesoAntes = $movs->slice(0, $iEntrada + 1)->filter($esPeso)->last();

        $inicio = [
            'fecha' => $entrada->fecha->toDateString(),
            'peso' => $entrada->cabezas > 0 ? (float) $entrada->kilos / $entrada->cabezas : 0.0,
            'como' => $this->comoEntro($entrada),
            'heredada_de' => null,
            // Día del último peso real antes de entrar (desde ahí se mide la GMD)
            'fecha_peso' => ($pesoAntes ?? $entrada)->fecha->toDateString(),
        ];

        // Si nació de una tropa que ya estaba en recría, la etapa empieza allá
        $madre = null;
        $esCreacion = $iEntrada === 0 && $entrada->tropa_relacionada_id && in_array($entrada->tipo, ['division', 'traslado'], true);
        if ($esCreacion && $nivel < 10) {
            $madre = $this->tropa($entrada->tropa_relacionada_id);
            $etapaMadre = $madre ? $this->etapa($madre, $categorias, $nivel + 1) : null;
            if ($etapaMadre && $etapaMadre['inicio']['fecha'] <= $inicio['fecha']) {
                $inicio['heredada_de'] = $madre;
                $inicio['fecha'] = $etapaMadre['inicio']['fecha'];
                $inicio['peso'] = $etapaMadre['inicio']['peso'];
                $inicio['como'] = $etapaMadre['inicio']['como'];
                $inicio['fecha_peso'] = $etapaMadre['inicio']['fecha_peso'];
            } else {
                $madre = null;
            }
        }

        // 2. Salida: cambio de categoría de toda la tropa a una que no es de recría, o tropa sin cabezas
        $fin = null;
        $saldo = 0;
        foreach ($movs as $i => $m) {
            $saldo += $m->cabezas;
            if ($i <= $iEntrada) {
                continue;
            }
            // Cambio de toda la tropa: es la misma tropa la que recibe el renglón positivo
            if ($m->tipo === 'cambio_categoria' && $m->cabezas > 0 && ! $m->tropa_relacionada_id && ! $enRecria($m)) {
                $fin = [
                    'fecha' => $m->fecha->toDateString(),
                    'peso' => (float) $m->kilos / $m->cabezas,
                    'cabezas' => (int) $m->cabezas,
                    'motivo' => 'Pasó a ' . ($m->categoria->nombre ?? 'otra categoría'),
                    'indice' => $i,
                ];
                break;
            }
            // Un traslado o cambio de toda la tropa resta y vuelve a sumar en la misma tropa: no la cierra
            $restaYSuma = in_array($m->tipo, ['traslado', 'cambio_categoria', 'division'], true) && ! $m->tropa_relacionada_id;
            if ($saldo <= 0 && $m->cabezas < 0 && ! $restaYSuma) {
                $fin = [
                    'fecha' => $m->fecha->toDateString(),
                    'peso' => (float) abs($m->kilos) / abs($m->cabezas),
                    'cabezas' => (int) abs($m->cabezas),
                    'motivo' => $this->motivoCierre($m),
                    'indice' => $i,
                ];
                break;
            }
        }

        $enCurso = $fin === null;
        if ($enCurso) {
            $cabezas = (int) $movs->sum('cabezas');
            $kilos = (float) $movs->sum('kilos');
            $fin = [
                'fecha' => now()->toDateString(),
                'peso' => $cabezas > 0 ? $kilos / $cabezas : 0.0,
                'cabezas' => $cabezas,
                'motivo' => null,
                'indice' => $movs->count() - 1,
            ];
        }

        // 3. Lo que pasó durante la etapa (en esta tropa)
        $durante = $movs->slice($iEntrada + 1, $fin['indice'] - $iEntrada);
        $mortandad = (int) abs($durante->where('tipo', 'mortandad')->sum('cabezas'));
        $vendidas = (int) abs($durante->where('tipo', 'salida')->where('cabezas', '<', 0)->sum('cabezas'));
        $separadas = $durante->filter(fn ($m) => $m->cabezas < 0 && $m->tropa_relacionada_id && in_array($m->tipo, ['division', 'traslado', 'cambio_categoria'], true));
        $egresaron = (int) abs($separadas->filter(fn ($m) => $m->tipo === 'cambio_categoria' && ! $this->relacionadaEnRecria($m, $categorias))->sum('cabezas'));
        $separaron = (int) abs($separadas->sum('cabezas')) - $egresaron;
        // Pesadas en la etapa: las de control y el ajuste de peso automático de una venta con balanza
        $pesadasPropias = $durante->filter(fn ($m) => $m->tipo === 'pesada' || ($m->tipo === 'ajuste' && $m->subtipo === 'peso'));
        $pesadasMadre = $madre ? $this->pesadasEntre($madre, $inicio['fecha'], $entrada->fecha->toDateString()) : collect();
        $pesadas = $pesadasPropias->count() + $pesadasMadre->count();
        // Día del último peso real de la etapa (el peso final del libro es el de esa pesada)
        $ultimaPesada = $pesadasPropias->last() ?? $pesadasMadre->last();
        $fin['fecha_peso'] = $ultimaPesada?->fecha->toDateString();
        // Cabezas con las que arrancó (en una tropa heredada: las que se separaron)
        $cabezasInicio = (int) $entrada->cabezas;

        // 4. Peso, días y ganancia
        // Días de la etapa (calendario) y días entre los dos pesos reales, que son los de la GMD:
        // si la última pesada fue antes de salir, no sabemos cuánto engordó después.
        $dias = (int) Carbon::parse($inicio['fecha'])->diffInDays(Carbon::parse($fin['fecha']));
        $diasPesado = $fin['fecha_peso'] ? (int) Carbon::parse($inicio['fecha_peso'])->diffInDays(Carbon::parse($fin['fecha_peso'])) : null;
        $ganancia = $pesadas > 0 ? $fin['peso'] - $inicio['peso'] : null;
        $gmd = $ganancia !== null && $diasPesado > 0 ? $ganancia / $diasPesado : null;
        $kgProducidos = $ganancia !== null ? max(0, $ganancia) * $fin['cabezas'] : null;

        // 5. Costo de la etapa (sanidad + alimentación), con la parte heredada si corresponde
        $costo = $this->costoEnRango($tropa, $inicio['fecha'], $fin['fecha'], true, $nivel);
        $costoTotal = $costo['sanidad'] + $costo['alimentacion'];

        return $this->etapas[$clave] = [
            'tropa' => $tropa,
            'en_curso' => $enCurso,
            'inicio' => $inicio,
            'fin' => $fin,
            'cabezas_inicio' => $cabezasInicio,
            'dias' => $dias,
            'dias_pesado' => $diasPesado,
            'mortandad' => $mortandad,
            'mortandad_pct' => $cabezasInicio > 0 ? $mortandad / $cabezasInicio * 100 : null,
            'vendidas' => $vendidas,
            'egresaron' => $egresaron,
            'separaron' => $separaron,
            'pesadas' => $pesadas,
            'ganancia' => $ganancia,
            'gmd' => $gmd,
            'kg_producidos' => $kgProducidos,
            'costo_sanidad' => $costo['sanidad'],
            'costo_alimentacion' => $costo['alimentacion'],
            'costo' => $costoTotal,
            'costo_cabeza' => $fin['cabezas'] > 0 ? $costoTotal / $fin['cabezas'] : null,
            'costo_kg' => $kgProducidos > 0 ? $costoTotal / $kgProducidos : null,
            'kg_alimento' => $costo['kg_alimento'],
            'conversion' => $kgProducidos > 0 && $costo['kg_alimento'] > 0 ? $costo['kg_alimento'] / $kgProducidos : null,
            'sin_precio' => $costo['sin_precio'],
        ];
    }

    /** Totales del informe: cabezas en recría, GMD y costo por kg ponderados por cabezas. */
    public function totales(Collection $etapas): array
    {
        $enCurso = $etapas->where('en_curso', true);
        $conGmd = $etapas->filter(fn ($e) => $e['gmd'] !== null && $e['fin']['cabezas'] > 0);
        $cabGmd = $conGmd->sum(fn ($e) => $e['fin']['cabezas']);
        $kg = $etapas->sum(fn ($e) => $e['kg_producidos'] ?? 0);
        $costoConKg = $etapas->filter(fn ($e) => ($e['kg_producidos'] ?? 0) > 0)->sum('costo');
        $inicio = $etapas->sum('cabezas_inicio');

        return [
            'tropas' => $etapas->count(),
            'en_curso' => $enCurso->count(),
            'cabezas_en_recria' => $enCurso->sum(fn ($e) => $e['fin']['cabezas']),
            'kilos_en_recria' => $enCurso->sum(fn ($e) => $e['fin']['cabezas'] * $e['fin']['peso']),
            'gmd' => $cabGmd > 0 ? $conGmd->sum(fn ($e) => $e['gmd'] * $e['fin']['cabezas']) / $cabGmd : null,
            'dias' => $etapas->count() ? $etapas->avg('dias') : null,
            'kg_producidos' => $kg,
            'costo' => $etapas->sum('costo'),
            'costo_kg' => $kg > 0 ? $costoConKg / $kg : null,
            'mortandad' => $etapas->sum('mortandad'),
            'mortandad_pct' => $inicio > 0 ? $etapas->sum('mortandad') / $inicio * 100 : null,
            'sin_pesadas' => $etapas->where('pesadas', 0)->count(),
            'sin_precio' => $etapas->sum('sin_precio'),
        ];
    }

    /**
     * Sanidad y alimentación de la tropa entre dos fechas (inclusive). Con $heredar, si la tropa
     * nació de otra después de "desde", suma la parte de la de origen de los días anteriores.
     */
    private function costoEnRango(Tropa $tropa, string $desde, string $hasta, bool $heredar, int $nivel): array
    {
        $enRango = fn ($x) => ($f = $x->fecha->toDateString()) >= $desde && $f <= $hasta;
        $trat = $tropa->tratamientos->filter($enRango);
        $alim = $tropa->alimentaciones->filter($enRango);

        $r = [
            'sanidad' => (float) $trat->sum('costo'),
            'alimentacion' => (float) $alim->sum('importe'),
            'kg_alimento' => (float) $alim->sum('kilos'),
            'sin_precio' => $alim->whereNull('importe')->count(),
        ];

        $primero = $this->movimientos($tropa)->first();
        if ($heredar && $nivel < 10 && $primero && $primero->tropa_relacionada_id && in_array($primero->tipo, ['division', 'traslado', 'cambio_categoria'], true)
            && $primero->fecha->toDateString() > $desde) {
            $madre = $this->tropa($primero->tropa_relacionada_id);
            if ($madre) {
                // Parte de la madre: cabezas que se separaron ÷ cabezas que tenía antes de separarse
                $antes = $this->cabezasAntesDe($madre, $primero->grupo, $primero->fecha->toDateString());
                $parte = $antes > 0 ? $primero->cabezas / $antes : 0;
                $diaAnterior = $primero->fecha->copy()->subDay()->toDateString();
                $m = $this->costoEnRango($madre, $desde, $diaAnterior, true, $nivel + 1);
                $r['sanidad'] += $m['sanidad'] * $parte;
                $r['alimentacion'] += $m['alimentacion'] * $parte;
                $r['kg_alimento'] += $m['kg_alimento'] * $parte;
                $r['sin_precio'] += $m['sin_precio'];
            }
        }

        return $r;
    }

    /** Cabezas de la tropa justo antes del movimiento del grupo dado (la separación). */
    private function cabezasAntesDe(Tropa $tropa, ?string $grupo, string $fecha): int
    {
        $suma = 0;
        foreach ($this->movimientos($tropa) as $m) {
            if (($grupo && $m->grupo === $grupo) || $m->fecha->toDateString() > $fecha) {
                break;
            }
            $suma += $m->cabezas;
        }

        return $suma;
    }

    /** Pesadas de la tropa entre dos fechas (inclusive), en orden. */
    private function pesadasEntre(Tropa $tropa, string $desde, string $hasta): Collection
    {
        return $this->movimientos($tropa)->filter(fn ($m) => $m->tipo === 'pesada'
            && $m->fecha->toDateString() >= $desde && $m->fecha->toDateString() <= $hasta)->values();
    }

    /** ¿La tropa a la que pasaron los animales sigue en recría? */
    private function relacionadaEnRecria(HaciendaMovimiento $m, array $categorias): bool
    {
        $otra = $this->tropa($m->tropa_relacionada_id);
        $primero = $otra ? $this->movimientos($otra)->first() : null;

        return $primero && in_array((int) $primero->categoria_id, $categorias, true);
    }

    private function comoEntro(HaciendaMovimiento $m): string
    {
        return match ($m->tipo) {
            'apertura' => 'Saldo inicial',
            'ingreso' => 'Ingreso' . ($m->subtipo_label ? ' · ' . $m->subtipo_label : ''),
            'cambio_categoria' => 'Cambio de categoría',
            default => Ganaderia::TIPOS[$m->tipo] ?? $m->tipo,
        };
    }

    private function motivoCierre(HaciendaMovimiento $m): string
    {
        return match ($m->tipo) {
            'salida' => $m->subtipo_label ?: 'Salida',
            'mortandad' => 'Mortandad',
            default => Ganaderia::TIPOS[$m->tipo] ?? $m->tipo,
        };
    }

    /** Movimientos de la tropa en orden (fecha y carga), con la categoría de cada renglón. */
    private function movimientos(Tropa $tropa): Collection
    {
        if (! $tropa->relationLoaded('movimientos')) {
            $tropa->load('movimientos.categoria');
        }

        return $tropa->movimientos->sortBy([fn ($a, $b) => $a->fecha <=> $b->fecha, fn ($a, $b) => $a->id <=> $b->id])->values();
    }

    private function tropa(?int $id): ?Tropa
    {
        if (! $id) {
            return null;
        }

        return $this->tropas[$id] ??= Tropa::with(['movimientos.categoria', 'tratamientos', 'alimentaciones'])->find($id);
    }

    private function sinTildes(string $s): string
    {
        return strtr($s, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U']);
    }
}

@extends('layouts.app')

@section('title', 'Tablero de hacienda')

{{--
    Tablero de Dirección (permiso reporte_ganadero): stock de hacienda y su evolución en el período.
    Los datos los arma App\Services\Ganaderia\TableroService.
--}}
@php
    $n = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
    $signo = fn ($v, $d = 0) => ($v > 0 ? '+' : ($v < 0 ? '−' : '')) . number_format(abs((float) $v), $d, ',', '.');
    $fecha = fn ($f) => \Carbon\Carbon::parse($f)->format('d/m/Y');
    $ini = $datos['inicio'];
    $fin = $datos['cierre'];
    $var = $fin['cabezas'] - $ini['cabezas'];
    $varPct = $ini['cabezas'] > 0 ? $var / $ini['cabezas'] * 100 : null;
    $diaAntes = \Carbon\Carbon::parse($filtros['desde'])->subDay()->format('d/m/Y');
    $mesesCorto = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    $mesesLargo = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $nombreMes = function ($ym, $largo = false) use ($mesesCorto, $mesesLargo) {
        [$a, $m] = explode('-', $ym);
        return $largo ? $mesesLargo[$m - 1] . ' ' . $a : $mesesCorto[$m - 1] . ' ' . substr($a, 2);
    };
    $colores = ['propia' => '#198754', 'terceros' => '#0d6efd'];
    $series = $filtros['tenencia'] ? [$filtros['tenencia']] : ['propia', 'terceros'];

    // ----- Gráfico: cabezas al cierre de cada mes, columnas apiladas por tenencia (SVG sin librerías) -----
    $meses = $datos['meses'];
    $grafico = null;
    if (collect($meses)->sum('cabezas') > 0) {
        $W = 760; $H = 260; $izq = 56; $der = 12; $arr = 22; $aba = 30;
        $max = max(collect($meses)->max('cabezas'), 1);
        // Escala "redonda": 4 o 5 marcas con un paso de 1, 2 o 5 × 10^k.
        $bruto = $max / 4;
        $pot = 10 ** floor(log10($bruto));
        $paso = collect([1, 2, 5, 10])->map(fn ($m) => $m * $pot)->first(fn ($p) => $p >= $bruto);
        $tope = ceil($max / $paso) * $paso;
        $alto = $H - $arr - $aba;
        $y = fn ($v) => round($arr + (1 - $v / $tope) * $alto, 1);
        $ranura = ($W - $izq - $der) / count($meses);
        $ancho = round(min(38, $ranura * 0.62), 1);
        $cada = (int) ceil(count($meses) / 12);   // cada cuántos meses se escribe la etiqueta

        // Rectángulo con las dos esquinas de arriba redondeadas (el extremo de la columna).
        $barra = function ($x, $yTop, $w, $h, $redondo) {
            $r = $redondo ? min(4, $h / 2, $w / 2) : 0;
            $yb = $yTop + $h;
            return "M{$x},{$yb} V" . ($yTop + $r) . " Q{$x},{$yTop} " . ($x + $r) . ",{$yTop} H" . ($x + $w - $r)
                . " Q" . ($x + $w) . ",{$yTop} " . ($x + $w) . "," . ($yTop + $r) . " V{$yb} Z";
        };

        $columnas = [];
        foreach ($meses as $i => $m) {
            $x = round($izq + $i * $ranura + ($ranura - $ancho) / 2, 1);
            $tramos = [];
            $base = $H - $aba;
            $visibles = array_values(array_filter($series, fn ($s) => $m[$s] > 0));
            foreach ($visibles as $k => $s) {
                $h = round($m[$s] / $tope * $alto, 1);
                $hueco = $k > 0 ? 2 : 0;   // 2 px de separación entre tramos
                $yTop = $base - $h;
                $tramos[] = ['d' => $barra($x, $yTop, $ancho, max($h - $hueco, 0.5), $k === count($visibles) - 1), 'color' => $colores[$s]];
                $base = $yTop;
            }
            $columnas[] = [
                'x' => $x, 'centro' => round($x + $ancho / 2, 1), 'tope' => $base,
                'tramos' => $tramos, 'mes' => $m,
                'etiqueta' => ($i % $cada === 0 || $i === count($meses) - 1) ? $nombreMes($m['mes']) : null,
                'hitX' => round($izq + $i * $ranura, 1),
            ];
        }
        $grafico = compact('W', 'H', 'izq', 'der', 'arr', 'aba', 'tope', 'paso', 'y', 'ranura', 'columnas');
    }
@endphp

@section('content')
<div class="page-wrap">
    <div class="card mat-card mb-3">
        <div class="card-header header-mint py-3">
            <div class="mat-header">
                <h3 class="mat-title">
                    <i class="fa-solid fa-chart-column me-2"></i> Tablero de hacienda
                    <small class="text-muted fw-normal ms-2">{{ $fecha($filtros['desde']) }} al {{ $fecha($filtros['hasta']) }}</small>
                </h3>
                <div class="ms-auto d-flex flex-wrap gap-2">
                    <a href="{{ route('ganadero.index') }}" class="btn btn-outline-primary btn-mat">
                        <i class="fa-solid fa-chart-pie me-1"></i> <span class="d-none d-sm-inline">Resultado Ganadero (Power BI)</span><span class="d-sm-none">Power BI</span>
                    </a>
                    <a href="{{ route('ganaderia.tablero.exportar', request()->query()) }}" class="btn btn-outline-success btn-mat">
                        <i class="fa-solid fa-file-excel me-1"></i> Excel
                    </a>
                </div>
            </div>
        </div>

        <div class="card-body">
            <form method="GET" action="{{ route('ganaderia.tablero') }}" class="row g-2 align-items-end">
                <div class="col-6 col-md-2">
                    <label class="form-label mb-1">Desde</label>
                    <input type="date" name="desde" class="form-control" value="{{ $filtros['desde'] }}" max="{{ now()->toDateString() }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label mb-1">Hasta</label>
                    <input type="date" name="hasta" class="form-control" value="{{ $filtros['hasta'] }}" max="{{ now()->toDateString() }}">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label mb-1">Establecimiento</label>
                    <select name="establecimiento_id" class="form-select">
                        <option value="">Todos</option>
                        @foreach ($establecimientos as $e)
                            <option value="{{ $e->id }}" @selected((string) $filtros['establecimiento_id'] === (string) $e->id)>{{ $e->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label mb-1">Tenencia</label>
                    <select name="tenencia" class="form-select">
                        <option value="">Todas</option>
                        @foreach ($tenencias as $k => $label)
                            <option value="{{ $k }}" @selected($filtros['tenencia'] === $k)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button class="btn btn-dark flex-fill"><i class="fa-solid fa-filter me-1"></i> Ver</button>
                    <a href="{{ route('ganaderia.tablero') }}" class="btn btn-outline-primary" title="Volver a los últimos 12 meses"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </form>
            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                <span class="small text-muted">Período:</span>
                @php $marcado = false; @endphp
                @foreach ($atajos as $label => [$d, $h])
                    @php
                        // Si dos atajos dan el mismo período (en diciembre, "Últimos 12 meses" y "Este año"), se marca solo el primero.
                        $activo = ! $marcado && $filtros['desde'] === $d && $filtros['hasta'] === $h;
                        $marcado = $marcado || $activo;
                    @endphp
                    <a href="{{ route('ganaderia.tablero', array_filter(['desde' => $d, 'hasta' => $h, 'establecimiento_id' => $filtros['establecimiento_id'], 'tenencia' => $filtros['tenencia']])) }}"
                       class="btn btn-sm rounded-pill {{ $activo ? 'btn-success' : 'btn-outline-success' }}">{{ $label }}</a>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Resumen al cierre del período --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="card mat-card tablero-kpi">
                <div class="k">Cabezas al {{ $fecha($filtros['hasta']) }}</div>
                <div class="v">{{ $n($fin['cabezas']) }}</div>
                <div class="s">
                    <strong class="{{ $var < 0 ? 'text-danger' : 'text-success' }}">{{ $signo($var) }}</strong>
                    @if ($varPct !== null) ({{ $signo($varPct, 1) }} %) @endif
                    desde el {{ $diaAntes }}
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card mat-card tablero-kpi">
                <div class="k">Kilos</div>
                <div class="v">{{ $n($fin['kilos']) }}</div>
                <div class="s">Al {{ $diaAntes }}: {{ $n($ini['kilos']) }} kg</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card mat-card tablero-kpi">
                <div class="k">Kg por cabeza</div>
                <div class="v">{{ $fin['kg_cabeza'] !== null ? $n($fin['kg_cabeza'], 1) : '—' }}</div>
                <div class="s">Al {{ $diaAntes }}: {{ $ini['kg_cabeza'] !== null ? $n($ini['kg_cabeza'], 1) . ' kg' : '—' }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card mat-card tablero-kpi">
                <div class="k">Propias · de terceros</div>
                <div class="v">{{ $n($fin['propia']) }} <span class="fs-5 fw-normal text-muted">·</span> {{ $n($fin['terceros']) }}</div>
                <div class="s">
                    @if ($fin['cabezas'] > 0)
                        {{ $n($fin['propia'] / $fin['cabezas'] * 100) }} % propias · {{ $n($fin['terceros'] / $fin['cabezas'] * 100) }} % en hotelería
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($inicioModulo && $inicioModulo >= $filtros['desde'] && $inicioModulo <= $filtros['hasta'])
        <div class="alert alert-info small py-2 mb-3">
            <i class="fa-solid fa-circle-info me-1"></i>
            El módulo arrancó el <strong>{{ $fecha($inicioModulo) }}</strong> con la carga del stock inicial (Apertura).
            Antes de esa fecha no hay datos, y la variación del período incluye esa carga.
        </div>
    @endif

    {{-- Evolución mensual --}}
    <div class="card mat-card mb-3">
        <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center gap-2">
            <h5 class="mb-0"><i class="fa-solid fa-chart-column text-success me-2"></i> Evolución del stock</h5>
            <span class="small text-muted">Cabezas al cierre de cada mes</span>
            @if ($grafico)
                <button class="btn btn-sm btn-outline-primary ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#tablaMeses" aria-expanded="false">
                    <i class="fa-solid fa-table me-1"></i> Ver como tabla
                </button>
            @endif
        </div>
        <div class="card-body">
            @if (! $grafico)
                <div class="text-muted">No había hacienda en el período elegido.</div>
            @else
                @if (count($series) > 1)
                    <div class="small d-flex flex-wrap gap-3 mb-2">
                        <span><span class="leyenda" style="background:{{ $colores['propia'] }}"></span> Propia</span>
                        <span><span class="leyenda" style="background:{{ $colores['terceros'] }}"></span> De terceros (hotelería)</span>
                    </div>
                @endif
                @php $y = $grafico['y']; @endphp
                <div class="grafico-wrap">
                    <div class="grafico-scroll">
                    <svg viewBox="0 0 {{ $grafico['W'] }} {{ $grafico['H'] }}" class="grafico-stock" role="img" aria-label="Cabezas al cierre de cada mes">
                        @for ($v = 0; $v <= $grafico['tope']; $v += $grafico['paso'])
                            <line x1="{{ $grafico['izq'] }}" x2="{{ $grafico['W'] - $grafico['der'] }}" y1="{{ $y($v) }}" y2="{{ $y($v) }}" stroke="{{ $v == 0 ? '#c9d3cd' : '#eef2ef' }}" stroke-width="1"/>
                            <text x="{{ $grafico['izq'] - 8 }}" y="{{ $y($v) + 4 }}" text-anchor="end" class="eje">{{ $n($v) }}</text>
                        @endfor

                        @foreach ($grafico['columnas'] as $i => $c)
                            @php
                                $m = $c['mes'];
                                $tip = ucfirst($nombreMes($m['mes'], true)) . '|' . $n($m['cabezas']) . ' cabezas|'
                                    . (count($series) > 1 ? 'Propias: ' . $n($m['propia']) . ' · De terceros: ' . $n($m['terceros']) . '|' : '')
                                    . $n($m['kilos']) . ' kg' . ($m['cabezas'] > 0 ? ' · ' . $n($m['kilos'] / $m['cabezas'], 1) . ' kg por cabeza' : '');
                            @endphp
                            <g class="col-mes" data-tip="{{ $tip }}">
                                <rect x="{{ $c['hitX'] }}" y="{{ $grafico['arr'] }}" width="{{ round($grafico['ranura'], 1) }}" height="{{ $grafico['H'] - $grafico['arr'] - $grafico['aba'] }}" class="hit"/>
                                @foreach ($c['tramos'] as $t)
                                    <path d="{{ $t['d'] }}" fill="{{ $t['color'] }}"/>
                                @endforeach
                                <title>{{ str_replace('|', ' — ', $tip) }}</title>
                            </g>
                            @if ($c['etiqueta'])
                                <text x="{{ $c['centro'] }}" y="{{ $grafico['H'] - 10 }}" text-anchor="middle" class="eje">{{ $c['etiqueta'] }}</text>
                            @endif
                            @if ($loop->last && $m['cabezas'] > 0)
                                <text x="{{ $c['centro'] }}" y="{{ $c['tope'] - 6 }}" text-anchor="middle" class="valor">{{ $n($m['cabezas']) }}</text>
                            @endif
                        @endforeach
                    </svg>
                    </div>
                    <div class="grafico-tip" id="tipStock" hidden></div>
                </div>

                <div class="collapse mt-3" id="tablaMeses">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Mes</th>
                                    @if (count($series) > 1)
                                        <th class="text-end">Propias</th>
                                        <th class="text-end">De terceros</th>
                                    @endif
                                    <th class="text-end">Cabezas</th>
                                    <th class="text-end">Kilos</th>
                                    <th class="text-end">Kg / cabeza</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($meses as $m)
                                    <tr>
                                        <td>{{ ucfirst($nombreMes($m['mes'], true)) }}</td>
                                        @if (count($series) > 1)
                                            <td class="text-end">{{ $n($m['propia']) }}</td>
                                            <td class="text-end">{{ $n($m['terceros']) }}</td>
                                        @endif
                                        <td class="text-end fw-semibold">{{ $n($m['cabezas']) }}</td>
                                        <td class="text-end">{{ $n($m['kilos']) }}</td>
                                        <td class="text-end">{{ $m['cabezas'] > 0 ? $n($m['kilos'] / $m['cabezas'], 1) : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Puente: de dónde sale la diferencia --}}
    <div class="card mat-card mb-3">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0"><i class="fa-solid fa-right-left text-success me-2"></i> Qué pasó en el período</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-1 tabla-puente">
                    <thead class="table-light">
                        <tr>
                            <th>Concepto</th>
                            <th class="text-end">Cabezas</th>
                            <th class="text-end">Kilos</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="fila-total">
                            <td>Stock al {{ $diaAntes }}</td>
                            <td class="text-end">{{ $n($ini['cabezas']) }}</td>
                            <td class="text-end">{{ $n($ini['kilos']) }}</td>
                        </tr>
                        @forelse ($datos['puente'] as $p)
                            <tr>
                                <td class="ps-3">{{ $p['label'] }}</td>
                                <td class="text-end {{ $p['cabezas'] < 0 ? 'text-danger' : '' }}">{{ $p['cabezas'] !== 0 ? $signo($p['cabezas']) : '—' }}</td>
                                <td class="text-end {{ $p['kilos'] < 0 ? 'text-danger' : '' }}">{{ $signo($p['kilos']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="ps-3 text-muted">Sin movimientos en el período.</td></tr>
                        @endforelse
                        <tr class="fila-total">
                            <td>Stock al {{ $fecha($filtros['hasta']) }}</td>
                            <td class="text-end">{{ $n($fin['cabezas']) }}</td>
                            <td class="text-end">{{ $n($fin['kilos']) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="small text-muted">
                El stock al inicio más cada concepto da el stock al cierre. <strong>Engorde</strong> son los kilos que sumaron las pesadas.
                Los traslados y cambios de categoría dentro de Taguay no cambian el total; solo aparecen al mirar algunos establecimientos y no todos.
            </div>
        </div>
    </div>

    {{-- Por establecimiento --}}
    <div class="card mat-card mb-3">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0"><i class="fa-solid fa-location-dot text-success me-2"></i> Por establecimiento <small class="text-muted fw-normal">al {{ $fecha($filtros['hasta']) }}</small></h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-1">
                    <thead class="table-light">
                        <tr>
                            <th>Establecimiento</th>
                            <th class="text-end">Cabezas</th>
                            <th class="text-end">Variación</th>
                            <th class="text-end">Propias</th>
                            <th class="text-end">De terceros</th>
                            <th class="text-end">Kilos</th>
                            <th class="text-end">Kg / cabeza</th>
                            <th class="text-end">Superficie ocupada</th>
                            <th class="text-end">Carga</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($datos['establecimientos'] as $e)
                            @php $d = $e['cabezas'] - $e['cabezas_inicio']; @endphp
                            <tr>
                                <td class="fw-semibold">{{ $e['nombre'] }}</td>
                                <td class="text-end fw-semibold">{{ $n($e['cabezas']) }}</td>
                                <td class="text-end {{ $d < 0 ? 'text-danger' : '' }}">{{ $d !== 0 ? $signo($d) : '—' }}</td>
                                <td class="text-end">{{ $n($e['propia']) }}</td>
                                <td class="text-end">{{ $n($e['terceros']) }}</td>
                                <td class="text-end">{{ $n($e['kilos']) }}</td>
                                <td class="text-end">{{ $e['cabezas'] > 0 ? $n($e['kilos'] / $e['cabezas'], 1) : '—' }}</td>
                                <td class="text-end">{{ $e['superficie'] > 0 ? $n($e['superficie'], 1) . ' ha' : '—' }}</td>
                                <td class="text-end">{{ $e['superficie'] > 0 ? $n($e['cabezas'] / $e['superficie'], 2) . ' cab/ha' : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-muted">Sin hacienda.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="small text-muted">
                <strong>Variación</strong>: cabezas de más o de menos que al {{ $diaAntes }}. <strong>Carga</strong>: cabezas por hectárea de los depósitos con hacienda (los que no tienen superficie cargada no se cuentan).
            </div>
        </div>
    </div>

    {{-- Por categoría --}}
    <div class="card mat-card mb-3">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0"><i class="fa-solid fa-tags text-success me-2"></i> Por categoría <small class="text-muted fw-normal">al {{ $fecha($filtros['hasta']) }}</small></h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Categoría</th>
                            <th>Grupo</th>
                            <th class="text-end">Cabezas</th>
                            <th class="text-end">Variación</th>
                            <th class="text-end">% del total</th>
                            <th class="text-end">Kilos</th>
                            <th class="text-end">Kg / cabeza</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($datos['categorias'] as $c)
                            @php $d = $c['cabezas'] - $c['cabezas_inicio']; @endphp
                            <tr>
                                <td class="fw-semibold">{{ $c['nombre'] }}</td>
                                <td class="text-muted">{{ $c['grupo'] ?? '—' }}</td>
                                <td class="text-end fw-semibold">{{ $n($c['cabezas']) }}</td>
                                <td class="text-end {{ $d < 0 ? 'text-danger' : '' }}">{{ $d !== 0 ? $signo($d) : '—' }}</td>
                                <td class="text-end">{{ $fin['cabezas'] > 0 ? $n($c['cabezas'] / $fin['cabezas'] * 100, 1) . ' %' : '—' }}</td>
                                <td class="text-end">{{ $n($c['kilos']) }}</td>
                                <td class="text-end">{{ $c['cabezas'] > 0 ? $n($c['kilos'] / $c['cabezas'], 1) : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-muted">Sin hacienda.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @can('ver_ganadero')
        <div class="small text-muted mb-3">
            Para ver el detalle por depósito y por tropa: <a href="{{ route('ganaderia.stock', ['fecha' => $filtros['hasta']]) }}">Stock de hacienda</a>.
        </div>
    @endcan
</div>

<style>
    .tablero-kpi { padding: 16px 18px; height: 100%; }
    .tablero-kpi .k { font-size: .8rem; text-transform: uppercase; letter-spacing: .04em; color: #5f6b64; }
    .tablero-kpi .v { font-size: 1.9rem; font-weight: 800; line-height: 1.15; color: #0b4d2c; }
    .tablero-kpi .s { font-size: .82rem; color: #5f6b64; min-height: 1.2em; }
    @media (max-width: 576px) { .tablero-kpi .v { font-size: 1.5rem; } }

    .grafico-wrap { position: relative; }
    .grafico-scroll { overflow-x: auto; }
    @media (max-width: 576px) { .grafico-stock { min-width: 620px; } }
    .grafico-stock { width: 100%; height: auto; display: block; }
    .grafico-stock .eje { font-size: 12px; fill: #6b7670; }
    .grafico-stock .valor { font-size: 12px; font-weight: 700; fill: #1f2a24; }
    .grafico-stock .hit { fill: transparent; }
    .grafico-stock .col-mes:hover .hit { fill: rgba(25, 135, 84, .06); }
    .leyenda { display: inline-block; width: 12px; height: 12px; border-radius: 3px; vertical-align: -1px; margin-right: 4px; }
    .grafico-tip {
        position: absolute; pointer-events: none; z-index: 5; background: #fff; border-radius: 8px;
        box-shadow: 0 4px 16px rgba(0, 0, 0, .16); padding: 8px 10px; font-size: .8rem; color: #1f2a24; white-space: nowrap;
    }
    .grafico-tip b { display: block; margin-bottom: 2px; }
    .tabla-puente .fila-total td { font-weight: 700; background: #f3f8f5; }
</style>

@push('scripts')
<script>
    // Tooltip de las columnas del gráfico: muestra el detalle del mes bajo el mouse o el dedo.
    (function () {
        const tip = document.getElementById('tipStock');
        if (!tip) return;
        const wrap = tip.parentElement;
        // En el celular el gráfico se desliza de costado: arranca mostrando el último mes.
        const scroll = wrap.querySelector('.grafico-scroll');
        if (scroll) scroll.scrollLeft = scroll.scrollWidth;
        wrap.querySelectorAll('.col-mes').forEach(function (g) {
            const mostrar = function (ev) {
                const partes = g.dataset.tip.split('|');
                tip.innerHTML = '';
                partes.forEach(function (p, i) {
                    const el = document.createElement(i === 0 ? 'b' : 'div');
                    el.textContent = p;
                    tip.appendChild(el);
                });
                tip.hidden = false;
                const caja = wrap.getBoundingClientRect();
                const px = (ev.touches ? ev.touches[0].clientX : ev.clientX) - caja.left;
                const izquierda = Math.min(Math.max(px - tip.offsetWidth / 2, 0), caja.width - tip.offsetWidth);
                tip.style.left = izquierda + 'px';
                tip.style.top = '0px';
            };
            g.addEventListener('mousemove', mostrar);
            g.addEventListener('touchstart', mostrar, { passive: true });
            g.addEventListener('mouseleave', function () { tip.hidden = true; });
        });
    })();
</script>
@endpush
@endsection

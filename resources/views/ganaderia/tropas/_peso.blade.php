{{--
    Peso y GMD de la tropa. Recibe: $tropa, $peso = ['puntos' => [...], 'resumen' => [...]]
    (lo calcula App\Services\Ganaderia\PesoService).
--}}
@php
    $n = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
    $gmdTxt = fn ($v) => $v === null ? '—' : ($v > 0 ? '+' : '') . number_format((float) $v, 3, ',', '.');
    $puntos = $peso['puntos'];
    $r = $peso['resumen'];

    // ----- Gráfico: evolución del peso promedio (SVG simple, sin librerías) -----
    $grafico = null;
    if (count($puntos) >= 2) {
        $W = 640; $H = 220; $izq = 48; $der = 16; $arr = 14; $aba = 30;
        $serie = collect($puntos)->map(fn ($p) => ['t' => $p['fecha']->timestamp, 'v' => $p['promedio'], 'p' => $p]);
        if ($r['proyectado_hoy'] !== null) {
            $serie->push(['t' => now()->startOfDay()->timestamp, 'v' => $r['proyectado_hoy'], 'p' => null]);
        }
        $t0 = $serie->min('t'); $t1 = max($serie->max('t'), $t0 + 86400);
        $v0 = $serie->min('v'); $v1 = $serie->max('v');
        $margen = max(($v1 - $v0) * 0.15, 5);
        $v0 = floor(($v0 - $margen) / 5) * 5; $v1 = ceil(($v1 + $margen) / 5) * 5;
        $x = fn ($t) => round($izq + ($t - $t0) / ($t1 - $t0) * ($W - $izq - $der), 1);
        $y = fn ($v) => round($arr + (1 - ($v - $v0) / ($v1 - $v0)) * ($H - $arr - $aba), 1);
        $reales = $serie->filter(fn ($s) => $s['p'] !== null)->values();
        $grafico = [
            'W' => $W, 'H' => $H, 'izq' => $izq, 'der' => $der, 'x' => $x, 'y' => $y,
            'linea' => $reales->map(fn ($s) => $x($s['t']) . ',' . $y($s['v']))->implode(' '),
            'reales' => $reales,
            'proy' => $r['proyectado_hoy'] !== null ? [$reales->last(), $serie->last()] : null,
            'marcas' => [$v0, ($v0 + $v1) / 2, $v1],
            'desde' => $puntos[0]['fecha'], 'hasta' => \Carbon\Carbon::createFromTimestamp($t1),
        ];
    }
@endphp

<div class="card mat-card mb-3">
    <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center gap-2">
        <h5 class="mb-0"><i class="fa-solid fa-weight-scale text-success me-2"></i> Peso y GMD</h5>
        @if ($tropa->estado === 'activa')
            <a href="{{ route('ganaderia.movimientos.create', ['tipo' => 'pesada', 'tropa' => $tropa->id]) }}" class="btn btn-outline-success btn-sm ms-auto">
                <i class="fa-solid fa-plus me-1"></i> Cargar pesada
            </a>
        @endif
    </div>
    <div class="card-body">
        @if ($r['pesadas'] === 0)
            <div class="text-muted">
                Todavía no hay pesadas de esta tropa.
                @if ($r['ultimo_peso'] !== null)
                    El peso inicial es de <strong>{{ $n($r['ultimo_peso'], 1) }} kg por cabeza</strong> ({{ $r['ultima_fecha']->format('d/m/Y') }}).
                @endif
                Con la primera pesada el sistema calcula la <strong>GMD</strong> (ganancia media diaria: cuántos kilos gana cada animal por día).
            </div>
        @else
            <div class="row g-3 mb-3">
                <div class="col-6 col-lg-3">
                    <div class="tropa-kpi">
                        <div class="k">Último peso</div>
                        <div class="v">{{ $n($r['ultimo_peso'], 1) }} <small class="fs-6 fw-normal">kg</small></div>
                        <div class="s">{{ $r['ultima_fecha']->format('d/m/Y') }} · hace {{ $r['dias_desde_ultima'] }} {{ $r['dias_desde_ultima'] === 1 ? 'día' : 'días' }}</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="tropa-kpi">
                        <div class="k">GMD último período</div>
                        <div class="v {{ $r['gmd_ultima'] !== null && $r['gmd_ultima'] < 0 ? 'text-danger' : '' }}">{{ $gmdTxt($r['gmd_ultima']) }} <small class="fs-6 fw-normal">kg/día</small></div>
                        <div class="s">Entre las dos últimas pesadas</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="tropa-kpi">
                        <div class="k">GMD acumulada</div>
                        <div class="v {{ $r['gmd_acumulada'] !== null && $r['gmd_acumulada'] < 0 ? 'text-danger' : '' }}">{{ $gmdTxt($r['gmd_acumulada']) }} <small class="fs-6 fw-normal">kg/día</small></div>
                        <div class="s">
                            @if ($r['ganancia_cabeza'] !== null)
                                {{ ($r['ganancia_cabeza'] > 0 ? '+' : '') . $n($r['ganancia_cabeza'], 1) }} kg por cabeza en {{ $r['dias_acumulados'] }} días
                            @endif
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="tropa-kpi">
                        <div class="k">Peso proyectado hoy</div>
                        <div class="v text-primary">{{ $r['proyectado_hoy'] !== null ? $n($r['proyectado_hoy'], 1) : '—' }} @if ($r['proyectado_hoy'] !== null)<small class="fs-6 fw-normal">kg</small>@endif</div>
                        <div class="s">{{ $r['proyectado_hoy'] !== null ? 'Estimado con la última GMD. No es una pesada.' : 'Se calcula al día siguiente de una pesada.' }}</div>
                    </div>
                </div>
            </div>

            @if ($grafico)
                @php $x = $grafico['x']; $y = $grafico['y']; @endphp
                <div class="mb-3">
                    <div class="small fw-semibold mb-1">Evolución del peso promedio (kg por cabeza)</div>
                    <svg viewBox="0 0 {{ $grafico['W'] }} {{ $grafico['H'] }}" class="grafico-peso" role="img" aria-label="Evolución del peso promedio de la tropa">
                        @foreach ($grafico['marcas'] as $marca)
                            <line x1="{{ $grafico['izq'] }}" x2="{{ $grafico['W'] - $grafico['der'] }}" y1="{{ $y($marca) }}" y2="{{ $y($marca) }}" stroke="#e3e9e5" stroke-width="1"/>
                            <text x="{{ $grafico['izq'] - 8 }}" y="{{ $y($marca) + 4 }}" text-anchor="end" class="eje">{{ $n($marca) }}</text>
                        @endforeach
                        <text x="{{ $grafico['izq'] }}" y="{{ $grafico['H'] - 8 }}" class="eje">{{ $grafico['desde']->format('d/m/Y') }}</text>
                        <text x="{{ $grafico['W'] - $grafico['der'] }}" y="{{ $grafico['H'] - 8 }}" text-anchor="end" class="eje">{{ $grafico['hasta']->format('d/m/Y') }}</text>

                        <polyline points="{{ $grafico['linea'] }}" fill="none" stroke="#198754" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>
                        @if ($grafico['proy'])
                            <line x1="{{ $x($grafico['proy'][0]['t']) }}" y1="{{ $y($grafico['proy'][0]['v']) }}" x2="{{ $x($grafico['proy'][1]['t']) }}" y2="{{ $y($grafico['proy'][1]['v']) }}" stroke="#0d6efd" stroke-width="2" stroke-dasharray="5 5"/>
                            <circle cx="{{ $x($grafico['proy'][1]['t']) }}" cy="{{ $y($grafico['proy'][1]['v']) }}" r="5" fill="#fff" stroke="#0d6efd" stroke-width="2">
                                <title>Proyectado hoy: {{ $n($grafico['proy'][1]['v'], 1) }} kg</title>
                            </circle>
                        @endif
                        @foreach ($grafico['reales'] as $s)
                            <circle cx="{{ $x($s['t']) }}" cy="{{ $y($s['v']) }}" r="5" fill="{{ $s['p']['real'] ? '#198754' : '#fff' }}" stroke="#198754" stroke-width="2">
                                <title>{{ $s['p']['fecha']->format('d/m/Y') }} · {{ $s['p']['etiqueta'] }}: {{ $n($s['v'], 1) }} kg</title>
                            </circle>
                        @endforeach
                    </svg>
                    <div class="small text-muted d-flex flex-wrap gap-3">
                        <span><span class="leyenda" style="background:#198754"></span> Peso real</span>
                        @if ($grafico['proy'])
                            <span><span class="leyenda" style="background:#0d6efd"></span> Proyectado a hoy (estimación)</span>
                        @endif
                    </div>
                </div>
            @endif
        @endif

        @if (count($puntos) >= 2)
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-1">
                    <thead class="table-light">
                        <tr>
                            <th>Fecha</th>
                            <th>Pesada</th>
                            <th class="text-end">Cab. pesadas</th>
                            <th class="text-end">Kg / cabeza</th>
                            <th class="text-end">Días</th>
                            <th class="text-end">Ganancia</th>
                            <th class="text-end">GMD</th>
                            <th class="text-end">Proyectado</th>
                            <th class="text-end">Desvío</th>
                            @role('admin') <th></th> @endrole
                        </tr>
                    </thead>
                    <tbody>
                        @foreach (array_reverse($puntos) as $p)
                            <tr>
                                <td class="text-nowrap">{{ $p['fecha']->format('d/m/Y') }}</td>
                                <td>
                                    {{ $p['etiqueta'] }}
                                    @if (! $p['real']) <span class="badge bg-light text-secondary border">estimado</span> @endif
                                    @if ($p['pesada']?->editado_at)
                                        <div class="small text-primary">Corrigió {{ $p['pesada']->editor->name ?? '—' }} el {{ $p['pesada']->editado_at->format('d/m/Y H:i') }}</div>
                                    @endif
                                    @if ($p['pesada']?->desbaste_pct > 0)
                                        <div class="small text-muted">Balanza {{ $n($p['pesada']->kilos_balanza) }} kg, desbaste {{ $n($p['pesada']->desbaste_pct, 1) }} %</div>
                                    @endif
                                </td>
                                <td class="text-end">{{ $p['cabezas_pesadas'] !== null ? $n($p['cabezas_pesadas']) . ' de ' . $n($p['cabezas_tropa']) : '—' }}</td>
                                <td class="text-end fw-semibold">{{ $n($p['promedio'], 1) }}</td>
                                <td class="text-end">{{ $p['dias'] ?? '—' }}</td>
                                <td class="text-end">{{ $p['ganancia'] !== null ? ($p['ganancia'] > 0 ? '+' : '') . $n($p['ganancia'], 1) : '—' }}</td>
                                <td class="text-end fw-semibold {{ $p['gmd'] !== null && $p['gmd'] < 0 ? 'text-danger' : '' }}">{{ $gmdTxt($p['gmd']) }}</td>
                                <td class="text-end text-primary">{{ $p['proyectado'] !== null ? $n($p['proyectado'], 1) : '—' }}</td>
                                <td class="text-end {{ $p['desvio'] !== null && $p['desvio'] < 0 ? 'text-danger' : '' }}">{{ $p['desvio'] !== null ? ($p['desvio'] > 0 ? '+' : '') . $n($p['desvio'], 1) : '—' }}</td>
                                @role('admin')
                                    <td class="text-end">
                                        @if ($p['pesada'] && $p['pesada']->tropa_id === $tropa->id)
                                            <a href="{{ route('ganaderia.pesadas.edit', $p['pesada']) }}" class="btn btn-sm btn-outline-primary" title="Corregir la pesada"><i class="fa-solid fa-pen"></i></a>
                                        @endif
                                    </td>
                                @endrole
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="form-text">
                <strong>GMD</strong> = diferencia entre el promedio de dos pesadas seguidas ÷ días entre ellas (kg por día).
                <strong>Proyectado</strong> = lo que se esperaba que pesara con la GMD del período anterior; el <strong>desvío</strong> es lo real menos lo proyectado.
                @if ($r['kilos_producidos'] !== null)
                    Kilos producidos por la tropa: <strong>{{ $n($r['kilos_producidos']) }} kg</strong>.
                @endif
            </div>
        @endif
    </div>
</div>

<style>
    .grafico-peso { width: 100%; max-width: 760px; height: auto; display: block; }
    .grafico-peso .eje { font-size: 11px; fill: #5f6b64; }
    .leyenda { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: 4px; }
</style>

@extends('layouts.app')

@section('title', 'Recría')

@php
    use Carbon\Carbon;
    $n = fn ($v, $d = 0) => $v === null ? '—' : number_format((float) $v, $d, ',', '.');
    $signo = fn ($v, $d = 0) => $v === null ? '—' : ($v > 0 ? '+' : '') . number_format((float) $v, $d, ',', '.');
    $f = fn ($fecha) => Carbon::parse($fecha)->format('d/m/Y');
    $estado = request('estado', 'todas');
    $nombresRecria = $categorias->whereIn('id', $categoriasRecria)->pluck('nombre');
@endphp

@section('content')
<div class="page-wrap">
    @include('ganaderia.abm._avisos')

    <div class="card mat-card mb-3">
        <div class="card-header header-mint py-3">
            <div class="mat-header">
                <h3 class="mat-title"><i class="fa-solid fa-seedling me-2"></i> Recría</h3>
                <div class="ms-auto d-flex flex-wrap gap-2">
                    @include('ganaderia._imprimir')
                    <a href="{{ route('ganaderia.recria.exportar', request()->query()) }}" class="btn btn-outline-success btn-mat"><i class="fa-solid fa-file-excel me-1"></i> Excel</a>
                </div>
            </div>
        </div>

        <div class="card-body">
            <p class="text-muted small mb-3 d-print-none">
                La etapa de recría de cada tropa: cuándo entró, cuánto engordó, cuánto costó y cómo terminó.
                Una tropa entra en recría cuando se carga en una categoría de recría (o se le hace un <strong>cambio de categoría</strong> a una de ellas)
                y sale con otro cambio de categoría, o cuando se vende.
            </p>

            <form method="GET" action="{{ route('ganaderia.recria.index') }}" class="d-print-none">
                <div class="row g-2 align-items-end">
                    <div class="col-6 col-md-3">
                        <label class="form-label mb-1">Etapa</label>
                        <select name="estado" class="form-select">
                            <option value="todas" @selected($estado === 'todas')>Todas</option>
                            <option value="en_curso" @selected($estado === 'en_curso')>En recría hoy</option>
                            <option value="terminadas" @selected($estado === 'terminadas')>Terminadas</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label mb-1">Establecimiento</label>
                        <select name="establecimiento_id" class="form-select">
                            <option value="">Todos</option>
                            @foreach ($establecimientos as $e)
                                <option value="{{ $e->id }}" @selected((string) request('establecimiento_id') === (string) $e->id)>{{ $e->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-5 d-flex gap-2">
                        <button class="btn btn-dark flex-fill"><i class="fa-solid fa-filter me-1"></i> Ver</button>
                        <a href="{{ route('ganaderia.recria.index') }}" class="btn btn-outline-secondary" title="Limpiar filtros"><i class="fa-solid fa-rotate-left"></i></a>
                    </div>
                </div>
                <div class="mt-2">
                    <span class="form-label small me-2">Categorías que cuentan como recría:</span>
                    @foreach ($categorias as $c)
                        <div class="form-check form-check-inline small">
                            <input class="form-check-input" type="checkbox" name="categorias[]" value="{{ $c->id }}" id="cat{{ $c->id }}" @checked(in_array($c->id, $categoriasRecria))>
                            <label class="form-check-label" for="cat{{ $c->id }}">{{ $c->nombre }}</label>
                        </div>
                    @endforeach
                </div>
            </form>

            {{-- Solo en el papel: qué se filtró --}}
            <div class="d-none d-print-block small">
                <strong>Etapa:</strong> {{ ['todas' => 'Todas', 'en_curso' => 'En recría hoy', 'terminadas' => 'Terminadas'][$estado] ?? 'Todas' }}
                · <strong>Establecimiento:</strong> {{ $establecimientos->firstWhere('id', request('establecimiento_id'))->nombre ?? 'Todos' }}
                · <strong>Categorías de recría:</strong> {{ $nombresRecria->implode(', ') ?: '—' }}
            </div>
        </div>
    </div>

    {{-- Totales --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3"><div class="rec-kpi"><div class="k">En recría hoy</div><div class="v">{{ $n($totales['cabezas_en_recria']) }} <small>cab.</small></div>
            <div class="s">{{ $n($totales['en_curso']) }} {{ $totales['en_curso'] === 1 ? 'tropa' : 'tropas' }} · {{ $n($totales['kilos_en_recria']) }} kg</div></div></div>
        <div class="col-6 col-lg-3"><div class="rec-kpi"><div class="k">GMD de la etapa</div><div class="v">{{ $totales['gmd'] !== null ? $signo($totales['gmd'], 3) : '—' }}</div>
            <div class="s">kg/día, promedio por cabeza · {{ $totales['dias'] !== null ? $n($totales['dias']) . ' días en promedio' : '' }}</div></div></div>
        <div class="col-6 col-lg-3"><div class="rec-kpi"><div class="k">Costo por kg producido</div><div class="v">{{ $totales['costo_kg'] !== null ? '$ ' . $n($totales['costo_kg'], 2) : '—' }}</div>
            <div class="s">Sanidad + alimentación ÷ {{ $n($totales['kg_producidos']) }} kg ganados</div></div></div>
        <div class="col-6 col-lg-3"><div class="rec-kpi"><div class="k">Mortandad en la etapa</div><div class="v">{{ $n($totales['mortandad']) }} <small>cab.</small></div>
            <div class="s">{{ $totales['mortandad_pct'] !== null ? $n($totales['mortandad_pct'], 1) . ' % de las que entraron' : '' }}</div></div></div>
    </div>

    @if ($totales['sin_pesadas'] > 0 || $totales['sin_precio'] > 0)
        <div class="alert alert-warning small py-2">
            <i class="fa-solid fa-triangle-exclamation me-1"></i>
            @if ($totales['sin_pesadas'] > 0)
                {{ $totales['sin_pesadas'] === 1 ? '1 tropa no tiene' : $totales['sin_pesadas'] . ' tropas no tienen' }} pesadas en la etapa: sin pesadas no se sabe cuánto engordaron.
            @endif
            @if ($totales['sin_precio'] > 0)
                Hay {{ $totales['sin_precio'] }} {{ $totales['sin_precio'] === 1 ? 'entrega' : 'entregas' }} de alimento sin precio: el costo está incompleto.
            @endif
        </div>
    @endif

    <div class="card mat-card">
        <div class="card-body">
            @if ($etapas->isEmpty())
                <div class="text-center text-muted py-4">
                    No hay tropas en recría para mostrar.
                    <div class="small mt-1">Para que una tropa aparezca, cargala en una categoría de recría o hacele un <strong>cambio de categoría</strong> a una de ellas.</div>
                </div>
            @else
                {{-- Escritorio --}}
                <div class="table-responsive d-none d-md-block">
                    <table class="table table-hover align-middle mb-1">
                        <thead class="table-light">
                            <tr>
                                <th>Tropa</th>
                                <th>Entrada</th>
                                <th>Salida</th>
                                <th class="text-end">Días</th>
                                <th class="text-end">Kg / cab.<div class="small fw-normal text-muted">entrada → fin</div></th>
                                <th class="text-end">GMD</th>
                                <th class="text-end">Mortandad</th>
                                <th class="text-end">Costo de la etapa</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($etapas as $e)
                                @php $t = $e['tropa']; @endphp
                                <tr>
                                    <td>
                                        <a href="{{ route('ganaderia.tropas.show', $t) }}" class="fw-semibold text-decoration-none">{{ $t->codigo }}</a>
                                        @if ($t->nombre) <span class="small text-muted">· {{ $t->nombre }}</span> @endif
                                        <div class="small text-muted">{{ $t->categoria->nombre ?? '' }} · {{ $t->deposito->nombre ?? '' }} ({{ $t->establecimiento->nombre ?? '' }})</div>
                                    </td>
                                    <td class="text-nowrap">
                                        {{ $f($e['inicio']['fecha']) }}
                                        <div class="small text-muted">{{ $e['inicio']['como'] }} · {{ $n($e['cabezas_inicio']) }} cab.</div>
                                        @if ($e['inicio']['heredada_de']) <div class="small text-muted">Venía de la tropa {{ $e['inicio']['heredada_de']->codigo }}</div> @endif
                                    </td>
                                    <td class="text-nowrap">
                                        @if ($e['en_curso'])
                                            <span class="badge bg-success">En recría</span>
                                            <div class="small text-muted">{{ $n($e['fin']['cabezas']) }} cab. hoy</div>
                                        @else
                                            {{ $f($e['fin']['fecha']) }}
                                            <div class="small text-muted">{{ $e['fin']['motivo'] }} · {{ $n($e['fin']['cabezas']) }} cab.</div>
                                        @endif
                                        @if ($e['egresaron'] > 0) <div class="small text-muted">{{ $n($e['egresaron']) }} cab. pasaron antes a otra categoría</div> @endif
                                        @if ($e['vendidas'] > 0 && $e['en_curso']) <div class="small text-muted">{{ $n($e['vendidas']) }} cab. vendidas</div> @endif
                                    </td>
                                    <td class="text-end">{{ $n($e['dias']) }}</td>
                                    <td class="text-end text-nowrap">
                                        {{ $n($e['inicio']['peso'], 1) }} → <strong>{{ $n($e['fin']['peso'], 1) }}</strong>
                                        <div class="small {{ $e['ganancia'] === null ? 'text-warning-emphasis' : 'text-muted' }}">{{ $e['ganancia'] !== null ? $signo($e['ganancia'], 1) . ' kg' : 'Sin pesadas' }}</div>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <span class="fw-semibold">{{ $e['gmd'] !== null ? $signo($e['gmd'], 3) : '—' }}</span>
                                        @if ($e['gmd'] !== null) <div class="small text-muted">en {{ $n($e['dias_pesado']) }} días entre pesadas</div> @endif
                                    </td>
                                    <td class="text-end">
                                        {{ $n($e['mortandad']) }}
                                        @if ($e['mortandad'] > 0) <div class="small text-muted">{{ $n($e['mortandad_pct'], 1) }} %</div> @endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                        $ {{ $n($e['costo']) }}
                                        <div class="small text-muted">{{ $e['costo_kg'] !== null ? '$ ' . $n($e['costo_kg'], 2) . ' por kg' : ($e['costo_cabeza'] !== null && $e['costo'] > 0 ? '$ ' . $n($e['costo_cabeza']) . ' por cab.' : '') }}</div>
                                        @if ($e['conversion'] !== null) <div class="small text-muted">Conversión {{ $n($e['conversion'], 1) }}</div> @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Celular --}}
                <div class="d-md-none">
                    @foreach ($etapas as $e)
                        @php $t = $e['tropa']; @endphp
                        <a href="{{ route('ganaderia.tropas.show', $t) }}" class="d-block border rounded-4 p-3 mb-2 bg-white text-decoration-none text-reset">
                            <div class="d-flex justify-content-between gap-2">
                                <div>
                                    <div class="fw-semibold">{{ $t->codigo }} <span class="small text-muted fw-normal">· {{ $t->categoria->nombre ?? '' }}</span></div>
                                    <div class="small text-muted">Desde el {{ $f($e['inicio']['fecha']) }} · {{ $n($e['dias']) }} días</div>
                                </div>
                                <div class="text-end">
                                    @if ($e['en_curso']) <span class="badge bg-success">En recría</span> @else <span class="badge bg-secondary">Terminada</span> @endif
                                    <div class="small fw-semibold mt-1">GMD {{ $e['gmd'] !== null ? $signo($e['gmd'], 3) : '—' }}</div>
                                </div>
                            </div>
                            <div class="small text-muted mt-1">{{ $n($e['inicio']['peso'], 1) }} → {{ $n($e['fin']['peso'], 1) }} kg/cab · $ {{ $n($e['costo']) }}</div>
                        </a>
                    @endforeach
                </div>
            @endif

            <p class="small text-muted mt-3 mb-0">
                <strong>GMD de la etapa</strong> = (kg por cabeza al final − kg por cabeza al entrar) ÷ días entre el último peso real antes de entrar
                (compra, saldo inicial o pesada) y la última pesada de la etapa, igual que en la ficha: los días sin pesar no la bajan.
                Sin pesadas en la etapa no se puede saber cuánto engordó. <strong>Costo de la etapa</strong> = sanidad + alimentación entre la entrada y la salida
                (si la tropa salió de otra que ya estaba en recría, trae su parte de esos días). No incluye la compra de la hacienda.
            </p>
        </div>
    </div>
</div>

<style>
    .rec-kpi { border: 1px solid #e3e9e5; border-radius: 14px; padding: 12px 16px; background: #fff; height: 100%; }
    .rec-kpi .k { font-size: .78rem; text-transform: uppercase; letter-spacing: .04em; color: #5f6b64; }
    .rec-kpi .v { font-size: 1.6rem; font-weight: 700; color: #0b4d2c; line-height: 1.2; }
    .rec-kpi .v small { font-size: .9rem; font-weight: 500; }
    .rec-kpi .s { font-size: .8rem; color: #5f6b64; }
</style>
@endsection

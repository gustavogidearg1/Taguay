@extends('layouts.app')

@section('title', 'Pesadas y GMD')

@php
    $n = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
    $gmd = fn ($v) => $v === null ? '—' : ($v > 0 ? '+' : '') . number_format((float) $v, 3, ',', '.');
    $diasAviso = 30;   // a partir de cuántos días sin pesar se avisa
@endphp

@section('content')
<div class="page-wrap">
    @include('ganaderia.abm._avisos')

    <div class="card mat-card">
        <div class="card-header header-mint py-3">
            <div class="mat-header">
                <h3 class="mat-title"><i class="fa-solid fa-weight-scale me-2"></i> Pesadas y GMD</h3>
                <div class="ms-auto d-flex flex-wrap gap-2">
                    <a href="{{ route('ganaderia.pesadas.exportar', request()->query()) }}" class="btn btn-outline-success btn-mat"><i class="fa-solid fa-file-excel me-1"></i> Excel</a>
                    <a href="{{ route('ganaderia.movimientos.create', ['tipo' => 'pesada']) }}" class="btn btn-success btn-mat"><i class="fa-solid fa-plus me-1"></i> Cargar pesada</a>
                </div>
            </div>
        </div>

        <div class="card-body">
            <p class="text-muted small mb-3">
                Una fila por tropa. La <strong>GMD</strong> (ganancia media diaria) son los kilos que gana cada animal por día: se calcula sola
                comparando pesadas, no se carga. El <strong>peso proyectado</strong> es una estimación a hoy con la última GMD.
            </p>

            <form method="GET" action="{{ route('ganaderia.pesadas.index') }}" class="row g-2 align-items-end mb-3">
                <div class="col-6 col-md-4">
                    <label class="form-label mb-1">Establecimiento</label>
                    <select name="establecimiento_id" class="form-select">
                        <option value="">Todos</option>
                        @foreach ($establecimientos as $e)
                            <option value="{{ $e->id }}" @selected((string) request('establecimiento_id') === (string) $e->id)>{{ $e->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label mb-1">Tropas</label>
                    <select name="estado" class="form-select">
                        <option value="activa" @selected($estado === 'activa')>Activas</option>
                        <option value="cerrada" @selected($estado === 'cerrada')>Cerradas</option>
                        <option value="todas" @selected($estado === 'todas')>Todas</option>
                    </select>
                </div>
                <div class="col-12 col-md-3 d-flex gap-2">
                    <button class="btn btn-dark flex-fill"><i class="fa-solid fa-filter me-1"></i> Filtrar</button>
                    <a href="{{ route('ganaderia.pesadas.index') }}" class="btn btn-outline-secondary" title="Limpiar"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </form>

            @if ($filas->isNotEmpty() && $conPesadas === 0)
                <div class="alert alert-light border small">
                    <i class="fa-solid fa-circle-info text-primary me-1"></i>
                    Todavía no se cargó ninguna pesada. Con la primera pesada de una tropa aparece su GMD, comparada contra el peso inicial.
                </div>
            @endif

            {{-- Escritorio --}}
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Tropa</th>
                            <th>Ubicación</th>
                            <th class="text-end">Cabezas</th>
                            <th class="text-end">Último peso</th>
                            <th class="text-end">Sin pesar</th>
                            <th class="text-end">GMD último período</th>
                            <th class="text-end">GMD acumulada</th>
                            <th class="text-end">Proyectado hoy</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($filas as $f)
                            @php $t = $f['tropa']; $r = $f['resumen']; @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('ganaderia.tropas.show', $t) }}" class="fw-semibold text-decoration-none">{{ $t->codigo }}</a>
                                    <div class="small text-muted">{{ $t->nombre ?: ($t->categoria->nombre ?? '') }}</div>
                                </td>
                                <td>{{ $t->deposito->nombre ?? '—' }}<div class="small text-muted">{{ $t->establecimiento->nombre ?? '' }}</div></td>
                                <td class="text-end">{{ $n($f['cabezas']) }}</td>
                                <td class="text-end">
                                    @if ($r['ultimo_peso'] !== null)
                                        <span class="fw-semibold">{{ $n($r['ultimo_peso'], 1) }} kg</span>
                                        <div class="small text-muted">{{ $r['ultima_fecha']->format('d/m/Y') }}{{ $r['pesadas'] === 0 ? ' · inicial' : '' }}</div>
                                    @else — @endif
                                </td>
                                <td class="text-end">
                                    @if ($r['dias_desde_ultima'] !== null && $t->estado === 'activa')
                                        <span class="badge {{ $r['dias_desde_ultima'] >= $diasAviso ? 'bg-warning text-dark' : 'bg-light text-secondary border' }}">{{ $r['dias_desde_ultima'] }} {{ $r['dias_desde_ultima'] === 1 ? 'día' : 'días' }}</span>
                                    @else — @endif
                                </td>
                                <td class="text-end fw-semibold {{ $r['gmd_ultima'] !== null && $r['gmd_ultima'] < 0 ? 'text-danger' : '' }}">{{ $gmd($r['gmd_ultima']) }}</td>
                                <td class="text-end {{ $r['gmd_acumulada'] !== null && $r['gmd_acumulada'] < 0 ? 'text-danger' : '' }}">
                                    {{ $gmd($r['gmd_acumulada']) }}
                                    @if ($r['dias_acumulados']) <div class="small text-muted">en {{ $r['dias_acumulados'] }} días</div> @endif
                                </td>
                                <td class="text-end text-primary">{{ $r['proyectado_hoy'] !== null ? $n($r['proyectado_hoy'], 1) . ' kg' : '—' }}</td>
                                <td class="text-end text-nowrap">
                                    @if ($t->estado === 'activa')
                                        <a href="{{ route('ganaderia.movimientos.create', ['tipo' => 'pesada', 'tropa' => $t->id]) }}" class="btn btn-sm btn-outline-success" title="Cargar pesada"><i class="fa-solid fa-weight-scale"></i></a>
                                    @endif
                                    <a href="{{ route('ganaderia.tropas.show', $t) }}" class="btn btn-sm btn-outline-primary" title="Ver la tropa"><i class="fa-solid fa-eye"></i></a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-4">No hay tropas para mostrar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Celular --}}
            <div class="d-md-none">
                @forelse ($filas as $f)
                    @php $t = $f['tropa']; $r = $f['resumen']; @endphp
                    <div class="border rounded-4 p-3 mb-2 bg-white">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <a href="{{ route('ganaderia.tropas.show', $t) }}" class="fw-bold text-decoration-none">{{ $t->codigo }}</a>
                                <span class="text-muted">· {{ $t->nombre ?: ($t->categoria->nombre ?? '') }}</span>
                                <div class="small text-muted">{{ $t->deposito->nombre ?? '' }} · {{ $n($f['cabezas']) }} cab.</div>
                            </div>
                            @if ($t->estado === 'activa')
                                <a href="{{ route('ganaderia.movimientos.create', ['tipo' => 'pesada', 'tropa' => $t->id]) }}" class="btn btn-sm btn-outline-success"><i class="fa-solid fa-weight-scale"></i></a>
                            @endif
                        </div>
                        <div class="row g-2 mt-1 small">
                            <div class="col-6"><div class="text-muted">Último peso</div><strong>{{ $r['ultimo_peso'] !== null ? $n($r['ultimo_peso'], 1) . ' kg' : '—' }}</strong></div>
                            <div class="col-6"><div class="text-muted">Sin pesar</div><strong>{{ $r['dias_desde_ultima'] !== null ? $r['dias_desde_ultima'] . ' días' : '—' }}</strong></div>
                            <div class="col-6"><div class="text-muted">GMD último período</div><strong class="{{ $r['gmd_ultima'] !== null && $r['gmd_ultima'] < 0 ? 'text-danger' : '' }}">{{ $gmd($r['gmd_ultima']) }}</strong></div>
                            <div class="col-6"><div class="text-muted">Proyectado hoy</div><strong class="text-primary">{{ $r['proyectado_hoy'] !== null ? $n($r['proyectado_hoy'], 1) . ' kg' : '—' }}</strong></div>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-4">No hay tropas para mostrar.</div>
                @endforelse
            </div>

            <div class="form-text mt-2">
                La GMD está en kilos por día. En amarillo, las tropas que llevan {{ $diasAviso }} días o más sin pesar.
            </div>
        </div>
    </div>
</div>
@endsection

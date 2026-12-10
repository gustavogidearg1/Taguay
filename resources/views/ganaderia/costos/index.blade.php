@extends('layouts.app')

@section('title', 'Costos de la hacienda')

@php $n = fn ($v, $d = 0) => $v === null ? '—' : number_format((float) $v, $d, ',', '.'); @endphp

@section('content')
<div class="page-wrap">
    @include('ganaderia.abm._avisos')

    <div class="card mat-card">
        <div class="card-header header-mint py-3">
            <div class="mat-header">
                <h3 class="mat-title"><i class="fa-solid fa-coins me-2"></i> Costos de la hacienda</h3>
                <div class="ms-auto d-flex flex-wrap gap-2">
                    <a href="{{ route('ganaderia.alimentacion.index') }}" class="btn btn-outline-secondary btn-mat"><i class="fa-solid fa-wheat-awn me-1"></i> Alimentación</a>
                    <a href="{{ route('ganaderia.costos.exportar', request()->query()) }}" class="btn btn-outline-success btn-mat"><i class="fa-solid fa-file-excel me-1"></i> Excel</a>
                </div>
            </div>
        </div>

        <div class="card-body">
            <p class="text-muted small mb-3">
                El costo de cada tropa: su compra, su sanidad y su alimentación. Cuando salen cabezas vendidas, se llevan su parte del costo
                y se compara con el precio de venta: eso es el <strong>resultado</strong>. No incluye gastos de estructura.
            </p>

            <form method="GET" action="{{ route('ganaderia.costos.index') }}" class="row g-2 align-items-end mb-3">
                <div class="col-12 col-md-4">
                    <label class="form-label mb-1">Establecimiento</label>
                    <select name="establecimiento_id" class="form-select">
                        <option value="">Todos</option>
                        @foreach ($establecimientos as $e)
                            <option value="{{ $e->id }}" @selected((string) request('establecimiento_id') === (string) $e->id)>{{ $e->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="cerradas" value="1" id="cerradas" @checked(request()->boolean('cerradas'))>
                        <label class="form-check-label" for="cerradas">Incluir tropas cerradas (ya vendidas)</label>
                    </div>
                </div>
                <div class="col-12 col-md-4 d-flex gap-2">
                    <button class="btn btn-dark flex-fill"><i class="fa-solid fa-filter me-1"></i> Filtrar</button>
                    <a href="{{ route('ganaderia.costos.index') }}" class="btn btn-outline-secondary" title="Limpiar"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </form>

            {{-- Totales --}}
            <div class="row g-3 mb-3">
                <div class="col-6 col-lg-3">
                    <div class="kpi-costo"><div class="k">Cabezas</div><div class="v">{{ $n($totales['cabezas']) }}</div></div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="kpi-costo"><div class="k">Costo de la hacienda</div><div class="v">$ {{ $n($totales['costo_actual']) }}</div>
                        <div class="s">Compra $ {{ $n($totales['compra']) }} · Sanidad $ {{ $n($totales['sanidad']) }} · Alim. $ {{ $n($totales['alimentacion']) }}</div></div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="kpi-costo"><div class="k">Costo por cabeza</div><div class="v">{{ $totales['costo_cabeza'] !== null ? '$ ' . $n($totales['costo_cabeza']) : '—' }}</div></div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="kpi-costo"><div class="k">Resultado de las ventas</div>
                        <div class="v {{ $totales['resultado'] === null ? '' : ($totales['resultado'] >= 0 ? 'text-success' : 'text-danger') }}">{{ $totales['resultado'] !== null ? '$ ' . $n($totales['resultado']) : '—' }}</div>
                        <div class="s">Ventas con precio de las tropas listadas</div></div>
                </div>
            </div>

            @if ($totales['sin_precio'] > 0)
                <div class="alert alert-warning small py-2">
                    <i class="fa-solid fa-circle-info me-1"></i>
                    {{ $totales['sin_precio'] }} {{ $totales['sin_precio'] === 1 ? 'tropa propia no tiene' : 'tropas propias no tienen' }} precio de compra: su costo no incluye la compra.
                    El administrador lo carga desde el historial de cada tropa.
                </div>
            @endif

            {{-- Escritorio --}}
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Tropa</th>
                            <th class="text-end">Cabezas</th>
                            <th class="text-end">Compra</th>
                            <th class="text-end">Sanidad</th>
                            <th class="text-end">Alimentación</th>
                            <th class="text-end">Costo actual</th>
                            <th class="text-end">Por cabeza</th>
                            <th class="text-end">Por kg producido</th>
                            <th class="text-end">Conversión</th>
                            <th class="text-end">Resultado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($filas as $f)
                            @php $t = $f['tropa']; $i = $f['indicadores']; @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('ganaderia.tropas.show', $t) }}" class="fw-semibold text-decoration-none">{{ $t->codigo }}</a>
                                    @if ($f['avisos']['compra_sin_precio']) <i class="fa-solid fa-circle-exclamation text-warning" title="Sin precio de compra"></i> @endif
                                    <div class="small text-muted">{{ $t->categoria->nombre ?? '' }} · {{ $t->establecimiento->nombre ?? '' }}{{ $t->tenencia === 'terceros' ? ' · Hotelería' : '' }}</div>
                                </td>
                                <td class="text-end">{{ $n($i['cabezas']) }}</td>
                                <td class="text-end">{{ $f['actual']['compra'] > 0 ? '$ ' . $n($f['actual']['compra']) : '—' }}</td>
                                <td class="text-end">{{ $f['actual']['sanidad'] > 0 ? '$ ' . $n($f['actual']['sanidad']) : '—' }}</td>
                                <td class="text-end">{{ $f['actual']['alimentacion'] > 0 ? '$ ' . $n($f['actual']['alimentacion']) : '—' }}</td>
                                <td class="text-end fw-semibold">{{ $i['costo_actual'] > 0 ? '$ ' . $n($i['costo_actual']) : '—' }}</td>
                                <td class="text-end">{{ $i['costo_actual'] > 0 && $i['costo_cabeza'] !== null ? '$ ' . $n($i['costo_cabeza']) : '—' }}</td>
                                <td class="text-end">{{ $i['costo_kg_producido'] !== null ? '$ ' . $n($i['costo_kg_producido'], 2) : '—' }}</td>
                                <td class="text-end">{{ $i['conversion'] !== null ? $n($i['conversion'], 1) . ' a 1' : '—' }}</td>
                                <td class="text-end fw-semibold {{ $i['resultado'] === null ? '' : ($i['resultado'] >= 0 ? 'text-success' : 'text-danger') }}">{{ $i['resultado'] !== null ? '$ ' . $n($i['resultado']) : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="text-center text-muted py-4">No hay tropas para mostrar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Celular --}}
            <div class="d-md-none">
                @foreach ($filas as $f)
                    @php $t = $f['tropa']; $i = $f['indicadores']; @endphp
                    <a href="{{ route('ganaderia.tropas.show', $t) }}" class="d-block border rounded-4 p-3 mb-2 bg-white text-decoration-none text-reset">
                        <div class="d-flex justify-content-between gap-2">
                            <div>
                                <div class="fw-semibold">{{ $t->codigo }} @if ($f['avisos']['compra_sin_precio']) <i class="fa-solid fa-circle-exclamation text-warning"></i> @endif</div>
                                <div class="small text-muted">{{ $n($i['cabezas']) }} cab. · {{ $t->categoria->nombre ?? '' }}</div>
                            </div>
                            <div class="text-end">
                                <div class="fw-semibold">{{ $i['costo_actual'] > 0 ? '$ ' . $n($i['costo_actual']) : '—' }}</div>
                                <div class="small text-muted">{{ $i['costo_actual'] > 0 && $i['costo_cabeza'] !== null ? '$ ' . $n($i['costo_cabeza']) . ' por cab.' : '' }}</div>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="form-text">
                <strong>Costo por kg producido:</strong> (sanidad + alimentación) ÷ kilos que ganó la tropa según las pesadas.
                <strong>Conversión:</strong> kilos de alimento por cada kilo ganado.
                <i class="fa-solid fa-circle-exclamation text-warning"></i> = sin precio de compra.
            </div>
        </div>
    </div>
</div>

<style>
    .kpi-costo { border: 1px solid #e3e9e5; border-radius: 14px; padding: 12px 16px; background: #fff; height: 100%; }
    .kpi-costo .k { font-size: .78rem; text-transform: uppercase; letter-spacing: .04em; color: #5f6b64; }
    .kpi-costo .v { font-size: 1.6rem; font-weight: 800; color: #0b4d2c; line-height: 1.2; }
    .kpi-costo .s { font-size: .78rem; color: #5f6b64; }
</style>
@endsection

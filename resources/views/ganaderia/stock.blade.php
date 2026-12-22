@extends('layouts.app')

@section('title', 'Stock de hacienda')

@php
    $n = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
    $esHoy = $filtros['fecha'] === now()->toDateString();
    $porEstablecimiento = $filas->groupBy('establecimiento');
@endphp

@section('content')
<div class="page-wrap">
    @include('ganaderia.abm._avisos')

    <div class="card mat-card mb-3">
        <div class="card-header header-mint py-3">
            <div class="mat-header">
                <h3 class="mat-title">
                    <i class="fa-solid fa-cow me-2"></i> Stock de hacienda
                    <small class="text-muted fw-normal ms-2">al {{ \Carbon\Carbon::parse($filtros['fecha'])->format('d/m/Y') }}{{ $esHoy ? ' (hoy)' : '' }}</small>
                </h3>
                <div class="ms-auto d-flex flex-wrap gap-2">
                    @include('ganaderia._imprimir')
                    <a href="{{ route('ganaderia.stock.exportar', request()->query()) }}" class="btn btn-outline-success btn-mat">
                        <i class="fa-solid fa-file-excel me-1"></i> Excel
                    </a>
                    <a href="{{ route('ganaderia.movimientos.create') }}" class="btn btn-success btn-mat">
                        <i class="fa-solid fa-plus me-1"></i> Cargar movimiento
                    </a>
                </div>
            </div>
        </div>

        <div class="card-body">
            {{-- Filtros --}}
            <form method="GET" action="{{ route('ganaderia.stock') }}" class="row g-2 align-items-end mb-1">
                <div class="col-6 col-md-2">
                    <label class="form-label mb-1">Fecha</label>
                    <input type="date" name="fecha" class="form-control" value="{{ $filtros['fecha'] }}" max="{{ now()->toDateString() }}">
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
                    <label class="form-label mb-1">Categoría</label>
                    <select name="categoria_id" class="form-select">
                        <option value="">Todas</option>
                        @foreach ($categorias as $c)
                            <option value="{{ $c->id }}" @selected((string) $filtros['categoria_id'] === (string) $c->id)>{{ $c->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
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
                    <a href="{{ route('ganaderia.stock') }}" class="btn btn-outline-secondary" title="Limpiar filtros"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </form>
            <div class="form-text d-print-none">Cambiá la fecha para ver cuánta hacienda había ese día. El stock se calcula sumando todos los movimientos hasta esa fecha.</div>
            {{-- Solo en el papel: qué filtros se aplicaron, porque el formulario no se imprime --}}
            <div class="d-none d-print-block small">
                <strong>Establecimiento:</strong> {{ $establecimientos->firstWhere('id', $filtros['establecimiento_id'])->nombre ?? 'Todos' }}
                · <strong>Categoría:</strong> {{ $categorias->firstWhere('id', $filtros['categoria_id'])->nombre ?? 'Todas' }}
                · <strong>Tenencia:</strong> {{ $tenencias[$filtros['tenencia']] ?? 'Todas' }}
            </div>
        </div>
    </div>

    {{-- Resumen --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="card mat-card stock-kpi">
                <div class="k">Cabezas</div>
                <div class="v">{{ $n($totales['cabezas']) }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card mat-card stock-kpi">
                <div class="k">Kilos</div>
                <div class="v">{{ $n($totales['kilos']) }}</div>
                <div class="s">{{ $totales['cabezas'] > 0 ? $n($totales['kilos'] / $totales['cabezas'], 1) . ' kg por cabeza' : '' }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card mat-card stock-kpi">
                <div class="k">Propias</div>
                <div class="v text-success">{{ $n($totales['propias']) }}</div>
                <div class="s">cabezas de Taguay</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card mat-card stock-kpi">
                <div class="k">De terceros</div>
                <div class="v text-primary">{{ $n($totales['terceros']) }}</div>
                <div class="s">cabezas en hotelería</div>
            </div>
        </div>
    </div>

    {{-- Detalle por establecimiento --}}
    @forelse ($porEstablecimiento as $establecimiento => $lineas)
        <div class="card mat-card mb-3">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h5 class="mb-0"><i class="fa-solid fa-location-dot text-success me-2"></i>{{ $establecimiento }}</h5>
                <span class="text-muted">
                    <strong>{{ $n($lineas->sum('cabezas')) }}</strong> cabezas · {{ $n($lineas->sum('kilos')) }} kg
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Depósito</th>
                                <th>Categoría</th>
                                <th>Tenencia</th>
                                <th class="text-end">Cabezas</th>
                                <th class="text-end">Kilos</th>
                                <th class="text-end">Kg / cabeza</th>
                                <th class="text-end pe-3" title="Cabezas por hectárea del depósito">Cab. / ha</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($lineas as $f)
                                <tr>
                                    <td class="ps-3 fw-semibold">
                                        {{ $f->deposito }}
                                        @if ($f->superficie_ha > 0) <span class="text-muted fw-normal small">· {{ $n($f->superficie_ha) }} ha</span> @endif
                                    </td>
                                    <td>
                                        {{ $f->categoria }}
                                        @if ($f->grupo) <div class="small text-muted">{{ $f->grupo }}</div> @endif
                                    </td>
                                    <td>
                                        @if ($f->tenencia === 'propia')
                                            <span class="badge bg-success">Propia</span>
                                        @else
                                            <span class="badge bg-primary">De terceros</span>
                                            <div class="small text-muted">{{ $f->propietario }}</div>
                                        @endif
                                    </td>
                                    <td class="text-end fw-semibold">{{ $n($f->cabezas) }}</td>
                                    <td class="text-end">{{ $n($f->kilos) }}</td>
                                    <td class="text-end">{{ $f->cabezas > 0 ? $n($f->kilos / $f->cabezas, 1) : '—' }}</td>
                                    <td class="text-end pe-3 text-muted">{{ $f->superficie_ha > 0 ? $n($f->cabezas / $f->superficie_ha, 2) : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @empty
        <div class="card mat-card">
            <div class="card-body text-center text-muted py-5">
                <i class="fa-solid fa-cow fa-2x mb-3 d-block opacity-50"></i>
                No hay hacienda para los filtros elegidos.
                <div class="mt-3">
                    <a href="{{ route('ganaderia.movimientos.create') }}" class="btn btn-success btn-mat">Cargar un ingreso</a>
                </div>
            </div>
        </div>
    @endforelse
</div>

<style>
    .stock-kpi { padding: 16px 18px; height: 100%; }
    .stock-kpi .k { font-size: .8rem; text-transform: uppercase; letter-spacing: .04em; color: #5f6b64; }
    .stock-kpi .v { font-size: 1.9rem; font-weight: 800; line-height: 1.15; color: #0b4d2c; }
    .stock-kpi .s { font-size: .82rem; color: #5f6b64; min-height: 1.2em; }
    @media (max-width: 576px) { .stock-kpi .v { font-size: 1.5rem; } }
</style>
@endsection

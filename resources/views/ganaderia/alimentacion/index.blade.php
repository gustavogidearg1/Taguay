@extends('layouts.app')

@section('title', 'Alimentación')

@php $n = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.'); @endphp

@section('content')
<div class="page-wrap">
    @include('ganaderia.abm._avisos')

    <div class="card mat-card">
        <div class="card-header header-mint py-3">
            <div class="mat-header">
                <h3 class="mat-title"><i class="fa-solid fa-wheat-awn me-2"></i> Alimentación</h3>
                <div class="ms-auto d-flex flex-wrap gap-2">
                    <a href="{{ route('ganaderia.costos.index') }}" class="btn btn-outline-secondary btn-mat"><i class="fa-solid fa-coins me-1"></i> Costos</a>
                    <a href="{{ route('ganaderia.alimentacion.exportar', request()->query()) }}" class="btn btn-outline-success btn-mat"><i class="fa-solid fa-file-excel me-1"></i> Excel</a>
                    <a href="{{ route('ganaderia.movimientos.create', ['tipo' => 'alimentacion']) }}" class="btn btn-success btn-mat"><i class="fa-solid fa-plus me-1"></i> Cargar alimentación</a>
                </div>
            </div>
        </div>

        <div class="card-body">
            <p class="text-muted small mb-3">
                Todas las entregas de alimento a las tropas. No cambian el stock: suman al costo de cada tropa.
                Cada entrega guarda el precio de ese día, aunque después cambie en el catálogo.
            </p>

            <form method="GET" action="{{ route('ganaderia.alimentacion.index') }}" class="row g-2 align-items-end mb-3">
                <div class="col-6 col-md-3">
                    <label class="form-label mb-1">Alimento</label>
                    <select name="alimento_id" class="form-select">
                        <option value="">Todos</option>
                        @foreach ($alimentos as $a)
                            <option value="{{ $a->id }}" @selected((string) request('alimento_id') === (string) $a->id)>{{ $a->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label mb-1">Establecimiento</label>
                    <select name="establecimiento_id" class="form-select">
                        <option value="">Todos</option>
                        @foreach ($establecimientos as $e)
                            <option value="{{ $e->id }}" @selected((string) request('establecimiento_id') === (string) $e->id)>{{ $e->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label mb-1">Desde</label>
                    <input type="date" name="desde" class="form-control" value="{{ request('desde') }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label mb-1">Hasta</label>
                    <input type="date" name="hasta" class="form-control" value="{{ request('hasta') }}">
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button class="btn btn-dark flex-fill"><i class="fa-solid fa-filter me-1"></i> Filtrar</button>
                    <a href="{{ route('ganaderia.alimentacion.index') }}" class="btn btn-outline-secondary" title="Limpiar"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </form>

            @if ($totales->cantidad > 0)
                <div class="small mb-2">
                    Lo filtrado: <strong>{{ $n($totales->cantidad) }}</strong> entregas ·
                    <strong>{{ $n($totales->kilos) }} kg</strong> de alimento ·
                    <strong>$ {{ $n($totales->importe) }}</strong>
                </div>
            @endif

            {{-- Escritorio --}}
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Fecha</th>
                            <th>Alimento</th>
                            <th>Tropa</th>
                            <th class="text-end">Cantidad</th>
                            <th class="text-end">Kg por cabeza</th>
                            <th class="text-end">Importe</th>
                            <th>Cargó</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($entregas as $a)
                            <tr>
                                <td class="text-nowrap">{{ $a->fecha->format('d/m/Y') }}</td>
                                <td>
                                    <a href="{{ route('ganaderia.alimentacion.show', $a) }}" class="fw-semibold text-decoration-none text-reset" title="Ver el detalle">{{ $a->alimento->nombre ?? '—' }}</a>
                                    <div class="small text-muted">{{ $a->alimento->tipo_label ?? '' }}</div>
                                </td>
                                <td>
                                    <a href="{{ route('ganaderia.tropas.show', $a->tropa_id) }}" class="fw-semibold text-decoration-none">{{ $a->tropa->codigo ?? '—' }}</a>
                                    <div class="small text-muted">{{ $a->tropa->deposito->nombre ?? '' }} · {{ $a->tropa->establecimiento->nombre ?? '' }}</div>
                                </td>
                                <td class="text-end text-nowrap">
                                    {{ $a->cantidad_texto }}
                                    @if ($a->kilos !== null && $a->unidad !== 'kg') <div class="small text-muted">{{ $n($a->kilos) }} kg</div> @endif
                                </td>
                                <td class="text-end">{{ $a->kilos_por_cabeza !== null ? $n($a->kilos_por_cabeza, 1) : '—' }}</td>
                                <td class="text-end text-nowrap">
                                    @if ($a->importe !== null) $ {{ $n($a->importe) }} @else <span class="badge bg-warning text-dark">Sin precio</span> @endif
                                </td>
                                <td class="small text-muted">
                                    <div class="d-flex align-items-start gap-2">
                                        <div>
                                            {{ $a->user->name ?? '—' }}<div>{{ $a->created_at?->format('d/m/Y H:i') }}</div>
                                            @if ($a->editado_at) <div class="text-primary">Corregida el {{ $a->editado_at->format('d/m/Y') }}</div> @endif
                                        </div>
                                        <div class="ms-auto d-flex gap-1">
                                            <a href="{{ route('ganaderia.alimentacion.show', $a) }}" class="btn btn-sm btn-outline-secondary" title="Ver el detalle"><i class="fa-solid fa-eye"></i></a>
                                            @role('admin')
                                                <a href="{{ route('ganaderia.alimentacion.edit', $a) }}" class="btn btn-sm btn-outline-primary" title="Corregir la entrega"><i class="fa-solid fa-pen"></i></a>
                                            @endrole
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">No hay entregas para mostrar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Celular --}}
            <div class="d-md-none">
                @forelse ($entregas as $a)
                    <a href="{{ route('ganaderia.alimentacion.show', $a) }}" class="d-block border rounded-4 p-3 mb-2 bg-white text-decoration-none text-reset">
                        <div class="d-flex justify-content-between gap-2">
                            <div>
                                <div class="fw-semibold">{{ $a->alimento->nombre ?? '—' }}</div>
                                <div class="small text-muted">{{ $a->fecha->format('d/m/Y') }} · {{ $a->tropa->codigo ?? '' }}</div>
                            </div>
                            <div class="text-end">
                                <div class="fw-semibold">{{ $a->cantidad_texto }}</div>
                                <div class="small text-muted">{{ $a->importe !== null ? '$ ' . $n($a->importe) : 'Sin precio' }}</div>
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="text-center text-muted py-4">No hay entregas para mostrar.</div>
                @endforelse
            </div>

            {{ $entregas->links() }}
        </div>
    </div>
</div>
@endsection

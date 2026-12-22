@extends('layouts.app')

@section('title', 'Sanidad')

@php $n = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.'); @endphp

@section('content')
<div class="page-wrap">
    @include('ganaderia.abm._avisos')

    <div class="card mat-card">
        <div class="card-header header-mint py-3">
            <div class="mat-header">
                <h3 class="mat-title"><i class="fa-solid fa-syringe me-2"></i> Sanidad</h3>
                <div class="ms-auto d-flex flex-wrap gap-2">
                    <a href="{{ route('ganaderia.alertas') }}" class="btn btn-outline-secondary btn-mat"><i class="fa-solid fa-bell me-1"></i> Alertas</a>
                    <a href="{{ route('ganaderia.sanidad.exportar', request()->query()) }}" class="btn btn-outline-success btn-mat"><i class="fa-solid fa-file-excel me-1"></i> Excel</a>
                    <a href="{{ route('ganaderia.movimientos.create', ['tipo' => 'sanidad']) }}" class="btn btn-success btn-mat"><i class="fa-solid fa-plus me-1"></i> Cargar tratamiento</a>
                </div>
            </div>
        </div>

        <div class="card-body">
            <p class="text-muted small mb-3">
                Todos los tratamientos cargados: vacunaciones, desparasitaciones y curativos. No cambian el stock.
                La <strong>carencia</strong> es la cantidad de días que tienen que pasar antes de poder faenar.
            </p>

            <form method="GET" action="{{ route('ganaderia.sanidad.index') }}" class="row g-2 align-items-end mb-3">
                <div class="col-6 col-md-3">
                    <label class="form-label mb-1">Tipo</label>
                    <select name="tipo" class="form-select">
                        <option value="">Todos</option>
                        @foreach ($tipos as $k => $label)
                            <option value="{{ $k }}" @selected(request('tipo') === $k)>{{ $label }}</option>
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
                    <a href="{{ route('ganaderia.sanidad.index') }}" class="btn btn-outline-secondary" title="Limpiar"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </form>

            @if ($costoTotal > 0)
                <div class="small mb-2">Costo sanitario de lo filtrado: <strong>$ {{ $n($costoTotal) }}</strong></div>
            @endif

            {{-- Escritorio --}}
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Fecha</th>
                            <th>Tratamiento</th>
                            <th>Tropa</th>
                            <th class="text-end">Cabezas</th>
                            <th>Carencia</th>
                            <th>Próxima</th>
                            <th class="text-end">Costo</th>
                            <th>Cargó</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tratamientos as $t)
                            <tr>
                                <td class="text-nowrap">{{ $t->fecha->format('d/m/Y') }}</td>
                                <td>
                                    <a href="{{ route('ganaderia.tratamientos.show', $t) }}" class="fw-semibold text-reset">{{ $t->descripcion }}</a>
                                    <div class="small text-muted">{{ $t->tipo_label }}{{ $t->motivo ? ' · ' . $t->motivo : '' }}</div>
                                </td>
                                <td>
                                    <a href="{{ route('ganaderia.tropas.show', $t->tropa_id) }}" class="fw-semibold text-decoration-none">{{ $t->tropa->codigo ?? '—' }}</a>
                                    <div class="small text-muted">{{ $t->tropa->deposito->nombre ?? '' }} · {{ $t->tropa->establecimiento->nombre ?? '' }}</div>
                                </td>
                                <td class="text-end">{{ $n($t->cabezas) }}</td>
                                <td class="text-nowrap">
                                    @if ($t->carencia_hasta)
                                        <span class="{{ ! $t->carencia_hasta->isPast() || $t->carencia_hasta->isToday() ? 'text-warning-emphasis fw-semibold' : 'text-muted' }}">hasta {{ $t->carencia_hasta->format('d/m/Y') }}</span>
                                    @else — @endif
                                </td>
                                <td class="text-nowrap">
                                    @if ($t->proxima_fecha)
                                        {{ $t->proxima_fecha->format('d/m/Y') }}
                                        @if ($t->proxima_estado === 'pendiente') <span class="badge bg-warning text-dark">Pendiente</span>
                                        @elseif ($t->proxima_estado === 'cumplida') <span class="badge bg-success">Hecha</span>
                                        @else <span class="badge bg-secondary">Descartada</span> @endif
                                    @else — @endif
                                </td>
                                <td class="text-end text-nowrap">{{ $t->costo !== null ? '$ ' . $n($t->costo) : '—' }}</td>
                                <td class="small text-muted">
                                    <div class="d-flex align-items-start gap-2">
                                        <div>
                                            {{ $t->user->name ?? '—' }}<div>{{ $t->created_at?->format('d/m/Y H:i') }}</div>
                                            @if ($t->editado_at) <div class="text-primary">Corregido el {{ $t->editado_at->format('d/m/Y') }}</div> @endif
                                        </div>
                                        <div class="ms-auto text-nowrap">
                                            <a href="{{ route('ganaderia.tratamientos.show', $t) }}" class="btn btn-sm btn-outline-secondary" title="Ver el detalle"><i class="fa-solid fa-eye"></i></a>
                                            @role('admin')
                                                <a href="{{ route('ganaderia.tratamientos.edit', $t) }}" class="btn btn-sm btn-outline-primary" title="Corregir el tratamiento"><i class="fa-solid fa-pen"></i></a>
                                            @endrole
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">No hay tratamientos para mostrar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Celular --}}
            <div class="d-md-none">
                @forelse ($tratamientos as $t)
                    <a href="{{ route('ganaderia.tratamientos.show', $t) }}" class="d-block border rounded-4 p-3 mb-2 bg-white text-decoration-none text-reset">
                        <div class="d-flex justify-content-between gap-2">
                            <div>
                                <div class="fw-semibold">{{ $t->descripcion }}</div>
                                <div class="small text-muted">{{ $t->fecha->format('d/m/Y') }} · {{ $t->tipo_label }} · {{ $t->tropa->codigo ?? '' }}</div>
                            </div>
                            <div class="text-end fw-semibold">{{ $n($t->cabezas) }} cab.</div>
                        </div>
                        @if ($t->carencia_hasta && ! $t->carencia_hasta->isPast())
                            <div class="small text-warning-emphasis fw-semibold mt-1">Carencia hasta {{ $t->carencia_hasta->format('d/m/Y') }}</div>
                        @endif
                    </a>
                @empty
                    <div class="text-center text-muted py-4">No hay tratamientos para mostrar.</div>
                @endforelse
            </div>

            {{ $tratamientos->links() }}
        </div>
    </div>
</div>
@endsection

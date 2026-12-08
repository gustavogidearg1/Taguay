@extends('layouts.app')

@section('title', 'Tropas')

@php $n = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.'); @endphp

@section('content')
<div class="page-wrap">
    @include('ganaderia.abm._avisos')

    <div class="card mat-card">
        <div class="card-header header-mint py-3">
            <div class="mat-header">
                <h3 class="mat-title"><i class="fa-solid fa-layer-group me-2"></i> Tropas</h3>
                <div class="ms-auto d-flex flex-wrap gap-2">
                    <a href="{{ route('ganaderia.stock') }}" class="btn btn-outline-secondary btn-mat"><i class="fa-solid fa-cow me-1"></i> Stock</a>
                    <a href="{{ route('ganaderia.movimientos.create') }}" class="btn btn-success btn-mat"><i class="fa-solid fa-plus me-1"></i> Cargar movimiento</a>
                </div>
            </div>
        </div>

        <div class="card-body">
            <p class="text-muted small mb-3">
                Una <strong>tropa</strong> es un grupo de animales que se maneja junto. Se crea sola al cargar un
                <strong>Ingreso</strong>, y sus cabezas cambian únicamente con movimientos.
            </p>

            <form method="GET" action="{{ route('ganaderia.tropas.index') }}" class="row g-2 align-items-end mb-3">
                <div class="col-12 col-md-3">
                    <label class="form-label mb-1">Buscar</label>
                    <input type="text" name="buscar" class="form-control" value="{{ $buscar }}" placeholder="Código o nombre…">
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
                    <label class="form-label mb-1">Categoría</label>
                    <select name="categoria_id" class="form-select">
                        <option value="">Todas</option>
                        @foreach ($categorias as $c)
                            <option value="{{ $c->id }}" @selected((string) request('categoria_id') === (string) $c->id)>{{ $c->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label mb-1">Estado</label>
                    <select name="estado" class="form-select">
                        <option value="activa" @selected($estado === 'activa')>Activas</option>
                        <option value="cerrada" @selected($estado === 'cerrada')>Cerradas</option>
                        <option value="todas" @selected($estado === 'todas')>Todas</option>
                    </select>
                </div>
                <div class="col-6 col-md-2 d-flex gap-2">
                    <button class="btn btn-dark flex-fill"><i class="fa-solid fa-filter me-1"></i> Filtrar</button>
                    <a href="{{ route('ganaderia.tropas.index') }}" class="btn btn-outline-secondary" title="Limpiar"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </form>

            {{-- Escritorio --}}
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Tropa</th>
                            <th>Categoría</th>
                            <th>Ubicación</th>
                            <th>Tenencia</th>
                            <th class="text-end">Cabezas</th>
                            <th class="text-end">Kilos</th>
                            <th class="text-end">Kg / cab.</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tropas as $t)
                            <tr class="{{ $t->estado === 'cerrada' ? 'text-muted' : '' }}">
                                <td>
                                    <a href="{{ route('ganaderia.tropas.show', $t) }}" class="fw-bold text-decoration-none">{{ $t->codigo }}</a>
                                    @if ($t->nombre) <div class="small text-muted">{{ $t->nombre }}</div> @endif
                                    @if ($t->estado === 'cerrada') <span class="badge bg-secondary">Cerrada</span> @endif
                                </td>
                                <td>{{ $t->categoria->nombre ?? '—' }}</td>
                                <td>
                                    {{ $t->deposito->nombre ?? '—' }}
                                    <div class="small text-muted">{{ $t->establecimiento->nombre ?? '' }}</div>
                                </td>
                                <td>
                                    @if ($t->tenencia === 'propia')
                                        <span class="badge bg-success">Propia</span>
                                    @else
                                        <span class="badge bg-primary">De terceros</span>
                                        <div class="small text-muted">{{ $t->propietario->name ?? '' }}</div>
                                    @endif
                                </td>
                                <td class="text-end fw-semibold">{{ $n($t->cabezas_actuales) }}</td>
                                <td class="text-end">{{ $n($t->kilos_actuales) }}</td>
                                <td class="text-end">{{ $t->cabezas_actuales > 0 ? $n($t->kilos_actuales / $t->cabezas_actuales, 1) : '—' }}</td>
                                <td class="text-end">
                                    <a href="{{ route('ganaderia.tropas.show', $t) }}" class="btn btn-sm btn-outline-secondary" title="Ver ficha"><i class="fa-solid fa-eye"></i></a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">No hay tropas para mostrar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Celular --}}
            <div class="d-block d-md-none">
                <div class="row g-3">
                    @forelse ($tropas as $t)
                        <div class="col-12">
                            <a href="{{ route('ganaderia.tropas.show', $t) }}" class="text-decoration-none text-reset">
                                <div class="border rounded-4 p-3 bg-white shadow-sm">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <div class="fw-bold">{{ $t->codigo }} <span class="fw-normal">· {{ $t->categoria->nombre ?? '' }}</span></div>
                                            <div class="small text-muted">{{ $t->deposito->nombre ?? '' }} · {{ $t->establecimiento->nombre ?? '' }}</div>
                                        </div>
                                        <span class="badge {{ $t->tenencia === 'propia' ? 'bg-success' : 'bg-primary' }}">{{ $t->tenencia === 'propia' ? 'Propia' : 'Terceros' }}</span>
                                    </div>
                                    <div class="mt-2">
                                        <span class="fs-5 fw-bold">{{ $n($t->cabezas_actuales) }}</span> cabezas
                                        <span class="text-muted">· {{ $n($t->kilos_actuales) }} kg</span>
                                    </div>
                                </div>
                            </a>
                        </div>
                    @empty
                        <div class="col-12"><div class="alert alert-light border text-center mb-0">No hay tropas para mostrar.</div></div>
                    @endforelse
                </div>
            </div>

            <div class="mt-3">{{ $tropas->links() }}</div>
        </div>
    </div>
</div>
@endsection

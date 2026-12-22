@extends('layouts.app')

@section('title', 'Movimientos de hacienda')

@php
    use App\Support\Ganaderia;
    $n = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
    $signo = fn ($v) => ($v > 0 ? '+' : '') . number_format((float) $v, 0, ',', '.');
@endphp

@section('content')
<div class="page-wrap">
    @include('ganaderia.abm._avisos')

    <div class="card mat-card">
        <div class="card-header header-mint py-3">
            <div class="mat-header">
                <h3 class="mat-title"><i class="fa-solid fa-list-check me-2"></i> Movimientos de hacienda</h3>
                <div class="ms-auto d-flex flex-wrap gap-2">
                    <a href="{{ route('ganaderia.stock') }}" class="btn btn-outline-secondary btn-mat"><i class="fa-solid fa-cow me-1"></i> Stock</a>
                    <a href="{{ route('ganaderia.movimientos.create') }}" class="btn btn-success btn-mat"><i class="fa-solid fa-plus me-1"></i> Cargar movimiento</a>
                </div>
            </div>
        </div>

        <div class="card-body">
            <form method="GET" action="{{ route('ganaderia.movimientos.index') }}" class="row g-2 align-items-end mb-3">
                <div class="col-6 col-md-3">
                    <label class="form-label mb-1">Tipo</label>
                    <select name="tipo" class="form-select">
                        <option value="">Todos</option>
                        @foreach ($tipos as $k => $label)
                            <option value="{{ $k }}" @selected($tipo === $k)>{{ $label }}</option>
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
                    <a href="{{ route('ganaderia.movimientos.index') }}" class="btn btn-outline-secondary" title="Limpiar"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </form>

            {{-- Escritorio --}}
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Fecha</th>
                            <th>Movimiento</th>
                            <th>Tropa</th>
                            <th>Depósito</th>
                            <th class="text-end">Cabezas</th>
                            <th class="text-end">Kilos</th>
                            <th>Cargó</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($movimientos as $m)
                            @php [$icono, $color] = Ganaderia::TIPOS_ESTILO[$m->tipo] ?? ['fa-circle', 'secondary']; @endphp
                            <tr>
                                <td class="text-nowrap">{{ $m->fecha->format('d/m/Y') }}</td>
                                <td>
                                    <span class="badge bg-{{ $color }}"><i class="fa-solid {{ $icono }} me-1"></i>{{ $m->tipo_label }}</span>
                                    @if ($m->subtipo && $m->subtipo !== 'peso') <div class="small text-muted">{{ $m->subtipo_label }}</div> @endif
                                    @if ($m->causaMortandad) <div class="small text-muted">{{ $m->causaMortandad->nombre }}</div> @endif
                                    @if ($m->tipo === 'pesada' && $m->pesada) <div class="small text-muted">{{ number_format((float) $m->pesada->peso_promedio, 1, ',', '.') }} kg por cabeza · {{ $m->pesada->cabezas_pesadas }} pesadas</div> @endif
                                </td>
                                <td>
                                    {{-- La tropa pudo haberse ido a un campo que el usuario no tiene asignado: sin enlace --}}
                                    @if ($m->tropa && auth()->user()->puedeVerEstablecimiento($m->tropa->establecimiento_id))
                                        <a href="{{ route('ganaderia.tropas.show', $m->tropa_id) }}" class="fw-semibold text-decoration-none">{{ $m->tropa->codigo }}</a>
                                    @else
                                        <span class="fw-semibold">{{ $m->tropa->codigo ?? '—' }}</span>
                                    @endif
                                    <div class="small text-muted">{{ $m->categoria->nombre ?? '' }}</div>
                                </td>
                                <td>
                                    {{ $m->deposito->nombre ?? '—' }}
                                    <div class="small text-muted">{{ $m->establecimiento->nombre ?? '' }}</div>
                                </td>
                                <td class="text-end fw-semibold {{ $m->cabezas > 0 ? 'text-success' : ($m->cabezas < 0 ? 'text-danger' : 'text-muted') }}">{{ $m->cabezas != 0 ? $signo($m->cabezas) : '—' }}</td>
                                <td class="text-end">{{ $signo($m->kilos) }}</td>
                                <td class="small text-muted">{{ $m->user->name ?? '—' }}<div>{{ $m->created_at?->format('d/m/Y H:i') }}</div>
                                    @if ($m->editado_at) <div class="text-primary">Corregido el {{ $m->editado_at->format('d/m/Y') }}</div> @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('ganaderia.movimientos.show', $m) }}" class="btn btn-sm btn-outline-secondary" title="Ver el detalle"><i class="fa-solid fa-eye"></i></a>
                                    @role('admin')
                                        <a href="{{ route('ganaderia.movimientos.edit', $m) }}" class="btn btn-sm btn-outline-primary" title="Editar o anular"><i class="fa-solid fa-pen"></i></a>
                                    @endrole
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">No hay movimientos para mostrar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Celular --}}
            <div class="d-block d-md-none">
                <div class="row g-3">
                    @forelse ($movimientos as $m)
                        @php [$icono, $color] = Ganaderia::TIPOS_ESTILO[$m->tipo] ?? ['fa-circle', 'secondary']; @endphp
                        <div class="col-12">
                            <a href="{{ route('ganaderia.movimientos.show', $m) }}" class="text-decoration-none text-reset">
                                <div class="border rounded-4 p-3 bg-white shadow-sm">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <span class="badge bg-{{ $color }}"><i class="fa-solid {{ $icono }} me-1"></i>{{ $m->tipo_label }}</span>
                                        <span class="fw-bold {{ $m->cabezas > 0 ? 'text-success' : ($m->cabezas < 0 ? 'text-danger' : 'text-muted') }}">{{ $m->cabezas != 0 ? $signo($m->cabezas) . ' cab.' : $signo($m->kilos) . ' kg' }}</span>
                                    </div>
                                    <div class="mt-2 fw-semibold">{{ $m->tropa->codigo ?? '' }} · {{ $m->categoria->nombre ?? '' }}</div>
                                    <div class="small text-muted">{{ $m->fecha->format('d/m/Y') }} · {{ $m->deposito->nombre ?? '' }} · {{ $m->establecimiento->nombre ?? '' }}</div>
                                </div>
                            </a>
                        </div>
                    @empty
                        <div class="col-12"><div class="alert alert-light border text-center mb-0">No hay movimientos para mostrar.</div></div>
                    @endforelse
                </div>
            </div>

            <div class="mt-3">{{ $movimientos->links() }}</div>
            <div class="form-text">Con <i class="fa-solid fa-eye"></i> se ve el detalle del movimiento. @role('admin') Con <i class="fa-solid fa-pen"></i> se corrige o se anula (anular, solo el último movimiento de la tropa). @endrole</div>
        </div>
    </div>
</div>
@endsection

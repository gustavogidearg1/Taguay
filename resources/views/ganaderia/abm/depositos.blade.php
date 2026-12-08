@extends('layouts.app')

@section('title', 'Depósitos ganaderos')

@section('content')
<div class="page-wrap">
    @include('ganaderia.abm._avisos')

    <div class="row g-3">
        {{-- ALTA --}}
        <div class="col-12 col-lg-4">
            <div class="card mat-card">
                <div class="card-header header-mint py-3">
                    <h3 class="mat-title mb-0"><i class="fa-solid fa-plus me-2"></i> Nuevo depósito</h3>
                </div>
                <div class="card-body">
                    <p class="text-muted small">
                        Un depósito es el <strong>potrero, corral o lote</strong> donde está la hacienda.
                        Es permanente: no cambia con la campaña.
                    </p>
                    <form action="{{ route('ganaderia.depositos.store') }}" method="POST">
                        @csrf
                        @include('ganaderia.abm._deposito_campos', ['d' => null, 'sufijo' => 'nuevo'])
                        <div class="d-flex justify-content-end">
                            <button class="btn btn-success btn-mat"><i class="fa-solid fa-floppy-disk me-1"></i> Guardar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- LISTADO --}}
        <div class="col-12 col-lg-8">
            <div class="card mat-card">
                <div class="card-header header-mint py-3">
                    <h3 class="mat-title mb-0"><i class="fa-solid fa-warehouse me-2"></i> Depósitos ganaderos</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Establecimiento</th>
                                    <th>Depósito</th>
                                    <th class="text-end">Superficie</th>
                                    <th class="text-center">Tropas</th>
                                    <th>Activo</th>
                                    <th class="text-end">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($depositos as $d)
                                    <tr>
                                        <td>{{ $d->establecimiento->nombre ?? '—' }}</td>
                                        <td class="fw-semibold">
                                            {{ $d->nombre }}
                                            @if ($d->codfinneg) <div class="small text-muted fw-normal">Finnegans: {{ $d->codfinneg }}</div> @endif
                                        </td>
                                        <td class="text-end">{{ $d->superficie_ha !== null ? number_format((float) $d->superficie_ha, 0, ',', '.') . ' ha' : '—' }}</td>
                                        <td class="text-center">{{ $d->tropas_count }}</td>
                                        <td><span class="badge {{ $d->activo ? 'bg-success' : 'bg-secondary' }}">{{ $d->activo ? 'Sí' : 'No' }}</span></td>
                                        <td class="text-end text-nowrap">
                                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#edit{{ $d->id }}" title="Editar">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            <form action="{{ route('ganaderia.depositos.destroy', $d) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('¿Eliminar el depósito {{ $d->nombre }}?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" title="Eliminar"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted py-4">No hay depósitos cargados.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @foreach ($depositos as $d)
        <div class="modal fade" id="edit{{ $d->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form action="{{ route('ganaderia.depositos.update', $d) }}" method="POST">
                        @csrf @method('PUT')
                        <div class="modal-header">
                            <h5 class="modal-title">Editar depósito</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            @include('ganaderia.abm._deposito_campos', ['d' => $d, 'sufijo' => $d->id])
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-success">Guardar cambios</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection

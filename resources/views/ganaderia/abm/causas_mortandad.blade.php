@extends('layouts.app')

@section('title', 'Causas de mortandad')

@section('content')
<div class="page-wrap">
    @include('ganaderia.abm._avisos')

    <div class="row g-3">
        {{-- ALTA --}}
        <div class="col-12 col-lg-4">
            <div class="card mat-card">
                <div class="card-header header-mint py-3">
                    <h3 class="mat-title mb-0"><i class="fa-solid fa-plus me-2"></i> Nueva causa</h3>
                </div>
                <div class="card-body">
                    <p class="text-muted small">
                        Las causas se eligen de una lista al registrar una muerte. Así después se puede
                        analizar de qué muere la hacienda.
                    </p>
                    <form action="{{ route('ganaderia.causas-mortandad.store') }}" method="POST">
                        @csrf
                        @include('ganaderia.abm._causa_campos', ['c' => null, 'sufijo' => 'nueva'])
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
                    <h3 class="mat-title mb-0"><i class="fa-solid fa-skull me-2"></i> Causas de mortandad</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Causa</th>
                                    <th class="text-center">Registros</th>
                                    <th>Activa</th>
                                    <th class="text-end">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($causas as $c)
                                    <tr>
                                        <td class="fw-semibold">{{ $c->nombre }}</td>
                                        <td class="text-center">{{ $c->movimientos_count }}</td>
                                        <td><span class="badge {{ $c->activo ? 'bg-success' : 'bg-secondary' }}">{{ $c->activo ? 'Sí' : 'No' }}</span></td>
                                        <td class="text-end text-nowrap">
                                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#edit{{ $c->id }}" title="Editar">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            <form action="{{ route('ganaderia.causas-mortandad.destroy', $c) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('¿Eliminar la causa {{ $c->nombre }}?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" title="Eliminar"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-4">No hay causas cargadas.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @foreach ($causas as $c)
        <div class="modal fade" id="edit{{ $c->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form action="{{ route('ganaderia.causas-mortandad.update', $c) }}" method="POST">
                        @csrf @method('PUT')
                        <div class="modal-header">
                            <h5 class="modal-title">Editar causa</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            @include('ganaderia.abm._causa_campos', ['c' => $c, 'sufijo' => $c->id])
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

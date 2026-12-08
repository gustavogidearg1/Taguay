@extends('layouts.app')

@section('title', 'Categorías de hacienda')

@section('content')
<div class="page-wrap">
    @include('ganaderia.abm._avisos')

    <div class="row g-3">
        {{-- ALTA --}}
        <div class="col-12 col-lg-4">
            <div class="card mat-card">
                <div class="card-header header-mint py-3">
                    <h3 class="mat-title mb-0"><i class="fa-solid fa-plus me-2"></i> Nueva categoría</h3>
                </div>
                <div class="card-body">
                    <form action="{{ route('ganaderia.categorias.store') }}" method="POST">
                        @csrf
                        @include('ganaderia.abm._categoria_campos', ['c' => null, 'sufijo' => 'nueva'])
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
                    <h3 class="mat-title mb-0"><i class="fa-solid fa-tags me-2"></i> Categorías de hacienda</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Categoría</th>
                                    <th>Grupo</th>
                                    <th>Cód. Finnegans</th>
                                    <th class="text-center">Tropas</th>
                                    <th>Activa</th>
                                    <th class="text-end">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($categorias as $c)
                                    <tr>
                                        <td class="fw-semibold">{{ $c->nombre }}</td>
                                        <td>{{ $c->grupo ?: '—' }}</td>
                                        <td class="text-muted">{{ $c->codigo ?: '—' }}</td>
                                        <td class="text-center">{{ $c->tropas_count }}</td>
                                        <td><span class="badge {{ $c->activo ? 'bg-success' : 'bg-secondary' }}">{{ $c->activo ? 'Sí' : 'No' }}</span></td>
                                        <td class="text-end text-nowrap">
                                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#edit{{ $c->id }}" title="Editar">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            <form action="{{ route('ganaderia.categorias.destroy', $c) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('¿Eliminar la categoría {{ $c->nombre }}?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" title="Eliminar"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted py-4">No hay categorías cargadas.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modales de edición (fuera de la tabla para que el HTML sea válido) --}}
    @foreach ($categorias as $c)
        <div class="modal fade" id="edit{{ $c->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form action="{{ route('ganaderia.categorias.update', $c) }}" method="POST">
                        @csrf @method('PUT')
                        <div class="modal-header">
                            <h5 class="modal-title">Editar categoría</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            @include('ganaderia.abm._categoria_campos', ['c' => $c, 'sufijo' => $c->id])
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

    <datalist id="gruposCategoria">
        @foreach ($grupos as $g) <option value="{{ $g }}"> @endforeach
    </datalist>
</div>
@endsection

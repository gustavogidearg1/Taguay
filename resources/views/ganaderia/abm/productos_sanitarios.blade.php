@extends('layouts.app')

@section('title', 'Productos sanitarios')

@section('content')
<div class="page-wrap">
    @include('ganaderia.abm._avisos')

    <div class="row g-3">
        {{-- ALTA --}}
        <div class="col-12 col-lg-4">
            <div class="card mat-card">
                <div class="card-header header-mint py-3">
                    <h3 class="mat-title mb-0"><i class="fa-solid fa-plus me-2"></i> Nuevo producto</h3>
                </div>
                <div class="card-body">
                    <p class="text-muted small">
                        Vacunas, antiparasitarios y medicamentos que se eligen al cargar un tratamiento.
                        Los <strong>días de carencia</strong> se proponen solos y marcan hasta cuándo no se puede faenar.
                    </p>
                    <form action="{{ route('ganaderia.productos-sanitarios.store') }}" method="POST">
                        @csrf
                        @include('ganaderia.abm._producto_sanitario_campos', ['p' => null, 'sufijo' => 'nuevo'])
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
                    <h3 class="mat-title mb-0"><i class="fa-solid fa-syringe me-2"></i> Productos sanitarios</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Producto</th>
                                    <th>Tipo</th>
                                    <th class="text-center">Carencia</th>
                                    <th class="text-center">Usos</th>
                                    <th>Activo</th>
                                    <th class="text-end">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($productos as $c)
                                    <tr>
                                        <td><span class="fw-semibold">{{ $c->nombre }}</span><div class="small text-muted">{{ $c->principio_activo }}{{ $c->dosis_sugerida !== null ? ' · ' . (float) $c->dosis_sugerida . ' ' . $c->unidad . ' por cabeza' : '' }}</div></td>
                                        <td>{{ $c->tipo_label }}</td>
                                        <td class="text-center">{{ $c->dias_carencia > 0 ? $c->dias_carencia . ' días' : '—' }}</td>
                                        <td class="text-center">{{ $c->tratamientos_count }}</td>
                                        <td><span class="badge {{ $c->activo ? 'bg-success' : 'bg-secondary' }}">{{ $c->activo ? 'Sí' : 'No' }}</span></td>
                                        <td class="text-end text-nowrap">
                                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#edit{{ $c->id }}" title="Editar">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            <form action="{{ route('ganaderia.productos-sanitarios.destroy', $c) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('¿Eliminar el producto {{ $c->nombre }}?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" title="Eliminar"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted py-4">Todavía no hay productos. Cargá el primero con el formulario.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @foreach ($productos as $c)
        <div class="modal fade" id="edit{{ $c->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form action="{{ route('ganaderia.productos-sanitarios.update', $c) }}" method="POST">
                        @csrf @method('PUT')
                        <div class="modal-header">
                            <h5 class="modal-title">Editar producto</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            @include('ganaderia.abm._producto_sanitario_campos', ['p' => $c, 'sufijo' => $c->id])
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

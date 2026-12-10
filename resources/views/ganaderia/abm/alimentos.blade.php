@extends('layouts.app')

@section('title', 'Alimentos')

@section('content')
<div class="page-wrap">
    @include('ganaderia.abm._avisos')

    <div class="row g-3">
        {{-- ALTA --}}
        <div class="col-12 col-lg-4">
            <div class="card mat-card">
                <div class="card-header header-mint py-3">
                    <h3 class="mat-title mb-0"><i class="fa-solid fa-plus me-2"></i> Nuevo alimento</h3>
                </div>
                <div class="card-body">
                    <p class="text-muted small">
                        Lo que se les da a las tropas: grano, silo, rollos, balanceado, sales…
                        El <strong>precio vigente</strong> se propone solo al cargar una entrega; cuando cambia, se actualiza acá.
                        Las entregas ya cargadas conservan el precio que tenían.
                    </p>
                    <form action="{{ route('ganaderia.alimentos.store') }}" method="POST">
                        @csrf
                        @include('ganaderia.abm._alimento_campos', ['p' => null, 'sufijo' => 'nuevo'])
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
                    <h3 class="mat-title mb-0"><i class="fa-solid fa-wheat-awn me-2"></i> Alimentos</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Alimento</th>
                                    <th>Tipo</th>
                                    <th class="text-end">Precio vigente</th>
                                    <th class="text-center">Usos</th>
                                    <th>Activo</th>
                                    <th class="text-end">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($alimentos as $c)
                                    <tr>
                                        <td><span class="fw-semibold">{{ $c->nombre }}</span><div class="small text-muted">Por {{ $c->unidad }}{{ $c->kg_por_unidad !== null ? ' de ' . number_format((float) $c->kg_por_unidad, 0, ',', '.') . ' kg' : '' }}</div></td>
                                        <td>{{ $c->tipo_label }}</td>
                                        <td class="text-end text-nowrap">
                                            @if ($c->precio !== null)
                                                $ {{ number_format((float) $c->precio, 2, ',', '.') }} / {{ $c->unidad }}
                                                <div class="small text-muted">{{ $c->precio_fecha ? 'desde el ' . $c->precio_fecha->format('d/m/Y') : '' }}</div>
                                            @else <span class="badge bg-warning text-dark">Sin precio</span> @endif
                                        </td>
                                        <td class="text-center">{{ $c->alimentaciones_count }}</td>
                                        <td><span class="badge {{ $c->activo ? 'bg-success' : 'bg-secondary' }}">{{ $c->activo ? 'Sí' : 'No' }}</span></td>
                                        <td class="text-end text-nowrap">
                                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#edit{{ $c->id }}" title="Editar">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            <form action="{{ route('ganaderia.alimentos.destroy', $c) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('¿Eliminar el alimento {{ $c->nombre }}?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" title="Eliminar"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted py-4">Todavía no hay alimentos. Cargá el primero con el formulario.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @foreach ($alimentos as $c)
        <div class="modal fade" id="edit{{ $c->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form action="{{ route('ganaderia.alimentos.update', $c) }}" method="POST">
                        @csrf @method('PUT')
                        <div class="modal-header">
                            <h5 class="modal-title">Editar alimento</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            @include('ganaderia.abm._alimento_campos', ['p' => $c, 'sufijo' => $c->id])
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
<script>
// "Kg por unidad" solo hace falta en rollos, fardos y bolsas (kg y tn se convierten solos)
document.querySelectorAll('[data-unidad-alimento]').forEach(function (sel) {
    const caja = document.querySelector('[data-kg-unidad="' + sel.dataset.unidadAlimento + '"]');
    const aplicar = () => { caja.hidden = ['kg', 'tn'].includes(sel.value); };
    sel.addEventListener('change', aplicar);
    aplicar();
});
</script>
@endsection

@extends('layouts.app')

@section('title', 'Corregir entrega de alimento')

@php $num = fn ($v) => $v === null ? '' : (float) $v; @endphp

@section('content')
<div class="page-wrap editar-wrap">
    <div class="card mat-card">
        <div class="card-header header-mint py-3">
            <div class="mat-header">
                <h3 class="mat-title"><i class="fa-solid fa-wheat-awn me-2"></i> Corregir entrega de alimento</h3>
                <div class="ms-auto"><a href="{{ route('ganaderia.tropas.show', $a->tropa_id) }}" class="btn btn-outline-secondary btn-mat">Volver</a></div>
            </div>
        </div>

        <div class="card-body">
            @include('ganaderia.abm._avisos')
            @include('ganaderia._registro_carga', ['registro' => $a])

            <p class="text-muted small">
                Al guardar se recalculan los <strong>kilos</strong>, los <strong>kilos por cabeza</strong> y el <strong>importe</strong>, y con ellos el costo de la tropa.
                La tropa no se puede cambiar: si la entrega se cargó en otra tropa, eliminala y cargala de nuevo.
            </p>

            <form action="{{ route('ganaderia.alimentacion.update', $a) }}" method="POST" autocomplete="off">
                @csrf @method('PUT')

                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Fecha <span class="text-danger">*</span></label>
                        <input type="date" name="fecha" class="form-control @error('fecha') is-invalid @enderror" value="{{ old('fecha', $a->fecha->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="col-12 col-md-8">
                        <label class="form-label fw-semibold">Alimento <span class="text-danger">*</span></label>
                        <select name="alimento_id" id="alimentoE" class="form-select @error('alimento_id') is-invalid @enderror" required>
                            @foreach ($alimentos as $al)
                                <option value="{{ $al->id }}" data-unidad="{{ $al->unidad }}" data-precio="{{ $al->precio !== null ? (float) $al->precio : '' }}" data-kg="{{ $al->factorKilos() ?? '' }}"
                                        @selected((string) old('alimento_id', $a->alimento_id) === (string) $al->id)>
                                    {{ $al->nombre }}{{ $al->activo ? '' : ' (inactivo)' }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">Si cambiás el alimento, se propone su precio vigente.</div>
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Cantidad entregada <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" name="cantidad" id="cantidadE" class="form-control @error('cantidad') is-invalid @enderror" value="{{ old('cantidad', $num($a->cantidad)) }}" min="0.01" step="0.01" required>
                            <span class="input-group-text" id="unidadE">{{ $a->unidad }}</span>
                        </div>
                        <div class="form-text">Lo que se le dio a toda la tropa.</div>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Precio por <span id="unidadPrecioE">{{ $a->unidad }}</span></label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" name="precio_unitario" id="precioE" class="form-control" value="{{ old('precio_unitario', $num($a->precio_unitario)) }}" min="0" step="0.01">
                        </div>
                        <div class="form-text">El que se usó en la entrega. Vacío = el vigente del catálogo.</div>
                    </div>
                    <div class="col-12 col-md-4 d-flex align-items-end">
                        <div class="registro-carga w-100 small" id="resultadoE"></div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Observación</label>
                        <textarea name="observacion" class="form-control" rows="2" maxlength="2000">{{ old('observacion', $a->observacion) }}</textarea>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 justify-content-end mt-4">
                    <a href="{{ route('ganaderia.tropas.show', $a->tropa_id) }}" class="btn btn-outline-secondary btn-mat">Cancelar</a>
                    <button class="btn btn-success btn-mat"><i class="fa-solid fa-floppy-disk me-1"></i> Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const sel = document.getElementById('alimentoE');
    const cant = document.getElementById('cantidadE');
    const precio = document.getElementById('precioE');
    const salida = document.getElementById('resultadoE');
    const cabezas = {{ (int) $a->cabezas_tropa }};
    const formato = (v, d = 0) => Number(v).toLocaleString('es-AR', { minimumFractionDigits: d, maximumFractionDigits: d });

    // Kilos e importe con lo que está escrito, antes de guardar
    function calcular() {
        const o = sel.selectedOptions[0];
        document.getElementById('unidadE').textContent = o.dataset.unidad;
        document.getElementById('unidadPrecioE').textContent = o.dataset.unidad;
        const c = parseFloat(cant.value || '0');
        const kg = o.dataset.kg ? c * parseFloat(o.dataset.kg) : null;
        const p = precio.value !== '' ? parseFloat(precio.value) : (o.dataset.precio !== '' ? parseFloat(o.dataset.precio) : null);
        let t = kg !== null ? '<strong>' + formato(kg) + ' kg</strong> · ' + formato(kg / cabezas, 1) + ' kg por cabeza' : 'Sin kilos por unidad';
        t += '<br>' + (p !== null ? '<strong class="text-success">$ ' + formato(c * p) + '</strong>' : '<span class="badge bg-warning text-dark">Sin precio</span>');
        salida.innerHTML = t;
    }

    sel.addEventListener('change', function () {
        const o = sel.selectedOptions[0];
        precio.value = o.dataset.precio;   // el precio vigente del alimento nuevo
        calcular();
    });
    [cant, precio].forEach(el => el.addEventListener('input', calcular));
    calcular();
});
</script>
@endsection

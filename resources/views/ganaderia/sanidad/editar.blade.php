@extends('layouts.app')

@section('title', 'Corregir tratamiento')

@php
    // "Toda la tropa" y "dosis × cabezas" se dejan vacíos para que se recalculen si cambia la fecha o la dosis
    $todaLaTropa = $t->cabezas === $t->cabezas_tropa;
    $totalCalculado = $t->dosis !== null && $t->cantidad_total !== null && abs((float) $t->dosis * $t->cabezas - (float) $t->cantidad_total) < 0.01;
    $num = fn ($v) => $v === null ? '' : (float) $v;
@endphp

@section('content')
<div class="page-wrap editar-wrap">
    <div class="card mat-card">
        <div class="card-header header-mint py-3">
            <div class="mat-header">
                <h3 class="mat-title"><i class="fa-solid fa-syringe me-2"></i> Corregir tratamiento</h3>
                <div class="ms-auto"><a href="{{ route('ganaderia.tropas.show', $t->tropa_id) }}" class="btn btn-outline-secondary btn-mat">Volver</a></div>
            </div>
        </div>

        <div class="card-body">
            @include('ganaderia.abm._avisos')
            @include('ganaderia._registro_carga', ['registro' => $t])

            <p class="text-muted small">
                Al guardar se recalculan la <strong>carencia</strong> y las <strong>próximas aplicaciones</strong> de la tropa.
                La tropa no se puede cambiar: si el tratamiento se cargó en otra tropa, eliminalo y cargalo de nuevo.
            </p>

            <form id="form-editar" action="{{ route('ganaderia.tratamientos.update', $t) }}" method="POST" autocomplete="off">
                @csrf @method('PUT')

                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Fecha <span class="text-danger">*</span></label>
                        <input type="date" name="fecha" id="fechaT" class="form-control @error('fecha') is-invalid @enderror" value="{{ old('fecha', $t->fecha->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="col-12 col-md-8">
                        <label class="form-label fw-semibold">Tipo de intervención <span class="text-danger">*</span></label>
                        <select name="subtipo" class="form-select @error('subtipo') is-invalid @enderror" required>
                            @foreach ($tipos as $k => $label)
                                <option value="{{ $k }}" @selected(old('subtipo', $t->tipo) === $k)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Producto</label>
                        <select name="producto_sanitario_id" id="productoT" class="form-select @error('producto_sanitario_id') is-invalid @enderror">
                            <option value="">— Sin producto (control u otro) —</option>
                            @foreach ($productos as $p)
                                <option value="{{ $p->id }}" data-unidad="{{ $p->unidad }}" data-dosis="{{ $p->dosis_sugerida !== null ? (float) $p->dosis_sugerida : '' }}" data-carencia="{{ $p->dias_carencia }}"
                                        @selected((string) old('producto_sanitario_id', $t->producto_sanitario_id) === (string) $p->id)>
                                    {{ $p->nombre }}{{ $p->principio_activo ? ' · ' . $p->principio_activo : '' }}{{ $p->activo ? '' : ' (inactivo)' }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">Al cambiar el producto se proponen su unidad y sus días de carencia.</div>
                    </div>

                    <div class="col-6 col-md-3">
                        <label class="form-label fw-semibold">Cabezas tratadas</label>
                        <input type="number" name="cabezas" id="cabezasT" class="form-control @error('cabezas') is-invalid @enderror" value="{{ old('cabezas', $todaLaTropa ? '' : $t->cabezas) }}" min="1" step="1" placeholder="Toda la tropa">
                        <div class="form-text">Vacío = toda la tropa ese día.</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label fw-semibold">Dosis por cabeza</label>
                        <div class="input-group">
                            <input type="number" name="dosis" id="dosisT" class="form-control" value="{{ old('dosis', $num($t->dosis)) }}" min="0" step="0.01">
                            <input type="text" name="unidad" id="unidadT" class="form-control" style="max-width: 80px" value="{{ old('unidad', $t->unidad) }}" maxlength="20" placeholder="ml">
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label fw-semibold">Cantidad total</label>
                        <input type="number" name="cantidad_total" class="form-control" value="{{ old('cantidad_total', $totalCalculado ? '' : $num($t->cantidad_total)) }}" min="0" step="0.01" placeholder="Se calcula sola">
                        <div class="form-text">Vacío = dosis × cabezas.</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label fw-semibold">Vía</label>
                        <select name="via" class="form-select">
                            <option value="">—</option>
                            @foreach ($vias as $k => $label)
                                <option value="{{ $k }}" @selected(old('via', $t->via) === $k)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-8">
                        <label class="form-label fw-semibold">Motivo o diagnóstico</label>
                        <input type="text" name="motivo" class="form-control @error('motivo') is-invalid @enderror" value="{{ old('motivo', $t->motivo) }}" maxlength="200">
                        <div class="form-text">Obligatorio en los tratamientos curativos.</div>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Días de carencia</label>
                        <input type="number" name="dias_carencia" id="diasT" class="form-control" value="{{ old('dias_carencia', $t->dias_carencia) }}" min="0" max="999" step="1">
                        <div class="form-text" id="ayudaCarT">Días antes de poder faenar.</div>
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Próxima aplicación</label>
                        <input type="date" name="proxima_fecha" class="form-control @error('proxima_fecha') is-invalid @enderror" value="{{ old('proxima_fecha', $t->proxima_fecha?->toDateString()) }}">
                        <div class="form-text">Vacío = no hay próxima.</div>
                    </div>
                    <div class="col-12 col-md-8">
                        <label class="form-label fw-semibold">¿Qué hay que hacer ese día?</label>
                        <input type="text" name="proxima_descripcion" class="form-control" value="{{ old('proxima_descripcion', $t->proxima_descripcion) }}" maxlength="150">
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Responsable de la aplicación</label>
                        <input type="text" name="responsable" class="form-control" value="{{ old('responsable', $t->responsable) }}" maxlength="100">
                    </div>
                    <div class="col-12 col-md-6">
                        @include('ganaderia._buscar_organizacion', ['campo' => 'veterinario_id', 'valor' => $t->veterinario_id, 'etiqueta' => 'Veterinario', 'ayuda' => 'Opcional.'])
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label fw-semibold">Lote del medicamento</label>
                        <input type="text" name="lote_medicamento" class="form-control" value="{{ old('lote_medicamento', $t->lote_medicamento) }}" maxlength="60">
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label fw-semibold">Vencimiento</label>
                        <input type="date" name="vencimiento_medicamento" class="form-control" value="{{ old('vencimiento_medicamento', $t->vencimiento_medicamento?->toDateString()) }}">
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Costo total ($)</label>
                        <input type="number" name="costo" class="form-control" value="{{ old('costo', $num($t->costo)) }}" min="0" step="0.01">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Observación</label>
                        <textarea name="observacion" class="form-control" rows="2" maxlength="2000">{{ old('observacion', $t->observacion) }}</textarea>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 justify-content-end mt-4">
                    <a href="{{ route('ganaderia.tropas.show', $t->tropa_id) }}" class="btn btn-outline-secondary btn-mat">Cancelar</a>
                    <button class="btn btn-success btn-mat"><i class="fa-solid fa-floppy-disk me-1"></i> Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const prod = document.getElementById('productoT');
    const unidad = document.getElementById('unidadT');
    const dosis = document.getElementById('dosisT');
    const dias = document.getElementById('diasT');
    const fecha = document.getElementById('fechaT');
    const ayuda = document.getElementById('ayudaCarT');

    // Al cambiar el producto se proponen sus datos (la dosis, solo si estaba vacía)
    prod.addEventListener('change', function () {
        const o = prod.selectedOptions[0];
        if (!o || !o.value) return;
        if (o.dataset.unidad) unidad.value = o.dataset.unidad;
        if (!dosis.value && o.dataset.dosis) dosis.value = o.dataset.dosis;
        dias.value = o.dataset.carencia || 0;
        mostrarCarencia();
    });

    // "Carencia hasta…" con la fecha y los días, igual que al cargar
    function mostrarCarencia() {
        const d = parseInt(dias.value || '0', 10);
        if (!fecha.value || !d) { ayuda.textContent = 'Sin carencia: se puede faenar.'; return; }
        const f = new Date(fecha.value + 'T00:00:00');
        f.setDate(f.getDate() + d);
        ayuda.innerHTML = '<strong class="text-warning-emphasis">Carencia hasta el ' + f.toLocaleDateString('es-AR', { day: '2-digit', month: '2-digit', year: 'numeric' }) + '.</strong> No faenar antes.';
    }
    [dias, fecha].forEach(el => el.addEventListener('input', mostrarCarencia));
    mostrarCarencia();
});
</script>
@include('ganaderia._buscar_organizacion_script')
@endsection

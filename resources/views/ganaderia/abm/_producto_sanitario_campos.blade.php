{{-- Campos de un producto sanitario. Variables: $p (ProductoSanitario o null), $sufijo, $tipos, $unidades. --}}
@php $v = fn ($campo, $defecto = null) => $p ? $p->{$campo} : old($campo, $defecto); @endphp
<div class="row g-3 mb-3">
    <div class="col-12">
        <label class="form-label fw-semibold">Nombre comercial <span class="text-danger">*</span></label>
        <input type="text" name="nombre" class="form-control @error('nombre') is-invalid @enderror" value="{{ $v('nombre') }}" required maxlength="120" placeholder="Ej.: Ivomec 1 %">
        @error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12">
        <label class="form-label fw-semibold">Principio activo</label>
        <input type="text" name="principio_activo" class="form-control" value="{{ $v('principio_activo') }}" maxlength="150" placeholder="Ej.: Ivermectina">
        <div class="form-text">La droga. Sirve para comparar productos de distintas marcas.</div>
    </div>
    <div class="col-6">
        <label class="form-label fw-semibold">Tipo <span class="text-danger">*</span></label>
        <select name="tipo" class="form-select" required>
            @foreach ($tipos as $k => $label)
                <option value="{{ $k }}" @selected($v('tipo', 'vacuna') === $k)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-6">
        <label class="form-label fw-semibold">Unidad de la dosis <span class="text-danger">*</span></label>
        <input type="text" name="unidad" class="form-control" value="{{ $v('unidad', 'ml') }}" maxlength="20" list="unidades_{{ $sufijo }}" required>
        <datalist id="unidades_{{ $sufijo }}">
            @foreach ($unidades as $u) <option value="{{ $u }}"> @endforeach
        </datalist>
    </div>
    <div class="col-6">
        <label class="form-label fw-semibold">Dosis sugerida</label>
        <input type="number" name="dosis_sugerida" class="form-control" value="{{ $v('dosis_sugerida') !== null ? (float) $v('dosis_sugerida') : '' }}" min="0" step="0.01">
        <div class="form-text">Por cabeza. Se muestra como ayuda al cargar.</div>
    </div>
    <div class="col-6">
        <label class="form-label fw-semibold">Días de carencia</label>
        <input type="number" name="dias_carencia" class="form-control" value="{{ $v('dias_carencia', 0) }}" min="0" max="999" step="1">
        <div class="form-text">Días antes de poder faenar (figura en el marbete).</div>
    </div>
    <div class="col-12">
        <label class="form-label fw-semibold">Observación</label>
        <input type="text" name="observacion" class="form-control" value="{{ $v('observacion') }}" maxlength="255">
    </div>
</div>

<div class="form-check mb-3">
    <input class="form-check-input" type="checkbox" name="activo" value="1" id="activo_{{ $sufijo }}" @checked($p ? $p->activo : true)>
    <label class="form-check-label" for="activo_{{ $sufijo }}">Activo</label>
    <div class="form-text">Si lo destildás, deja de aparecer al cargar un tratamiento.</div>
</div>

{{-- Campos de un alimento. Variables: $p (Alimento o null), $sufijo, $tipos, $unidades. --}}
@php $v = fn ($campo, $defecto = null) => $p ? $p->{$campo} : old($campo, $defecto); @endphp
<div class="row g-3 mb-3">
    <div class="col-12">
        <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
        <input type="text" name="nombre" class="form-control @error('nombre') is-invalid @enderror" value="{{ $v('nombre') }}" required maxlength="120" placeholder="Ej.: Maíz grano partido">
        @error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-6">
        <label class="form-label fw-semibold">Tipo <span class="text-danger">*</span></label>
        <select name="tipo" class="form-select" required>
            @foreach ($tipos as $k => $label)
                <option value="{{ $k }}" @selected($v('tipo', 'grano') === $k)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-6">
        <label class="form-label fw-semibold">Unidad <span class="text-danger">*</span></label>
        <select name="unidad" class="form-select" required data-unidad-alimento="{{ $sufijo }}">
            @foreach ($unidades as $u)
                <option value="{{ $u }}" @selected($v('unidad', 'kg') === $u)>{{ $u }}</option>
            @endforeach
        </select>
        <div class="form-text">En qué se cuenta al entregarlo.</div>
    </div>
    <div class="col-6" data-kg-unidad="{{ $sufijo }}">
        <label class="form-label fw-semibold">Kg por unidad</label>
        <input type="number" name="kg_por_unidad" class="form-control" value="{{ $v('kg_por_unidad') !== null ? (float) $v('kg_por_unidad') : '' }}" min="0.01" step="0.01" placeholder="Ej.: 450">
        <div class="form-text">Cuánto pesa un rollo, fardo o bolsa. Sirve para la conversión alimenticia.</div>
    </div>
    <div class="col-6">
        <label class="form-label fw-semibold">Precio vigente</label>
        <div class="input-group">
            <span class="input-group-text">$</span>
            <input type="number" name="precio" class="form-control" value="{{ $v('precio') !== null ? (float) $v('precio') : '' }}" min="0" step="0.01">
        </div>
        <div class="form-text">Por unidad. Se propone al cargar una entrega. Si es de producción propia (silo, rollos), un precio estimado.</div>
    </div>
    <div class="col-6">
        <label class="form-label fw-semibold">Rige desde</label>
        <input type="date" name="precio_fecha" class="form-control" value="{{ $p?->precio_fecha?->toDateString() ?? old('precio_fecha') }}">
        <div class="form-text">Vacío = hoy, si cambiaste el precio.</div>
    </div>
    <div class="col-12">
        <label class="form-label fw-semibold">Observación</label>
        <input type="text" name="observacion" class="form-control" value="{{ $v('observacion') }}" maxlength="255">
    </div>
</div>

<div class="form-check mb-3">
    <input class="form-check-input" type="checkbox" name="activo" value="1" id="activo_{{ $sufijo }}" @checked($p ? $p->activo : true)>
    <label class="form-check-label" for="activo_{{ $sufijo }}">Activo</label>
    <div class="form-text">Si lo destildás, deja de aparecer al cargar una entrega.</div>
</div>

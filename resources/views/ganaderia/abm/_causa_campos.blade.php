{{-- Campos de una causa de mortandad. Variables: $c (CausaMortandad o null) y $sufijo. --}}
<div class="row g-3 mb-3">
    <div class="col-8">
        <label class="form-label fw-semibold">Causa <span class="text-danger">*</span></label>
        <input type="text" name="nombre" class="form-control @error('nombre') is-invalid @enderror"
               value="{{ $c ? $c->nombre : old('nombre') }}" required maxlength="100" placeholder="Ej.: Neumonía">
        @error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
        <div class="form-text">Corta y clara. Los detalles van en la observación de cada registro.</div>
    </div>
    <div class="col-4">
        <label class="form-label fw-semibold">Orden</label>
        <input type="number" name="orden" class="form-control" value="{{ $c ? $c->orden : old('orden', 0) }}" min="0" max="9999">
        <div class="form-text">Menor, primero.</div>
    </div>
</div>

<div class="form-check mb-3">
    <input class="form-check-input" type="checkbox" name="activo" value="1" id="activo_{{ $sufijo }}" @checked($c ? $c->activo : true)>
    <label class="form-check-label" for="activo_{{ $sufijo }}">Activa</label>
    <div class="form-text">Si la destildás, deja de aparecer al cargar una mortandad.</div>
</div>

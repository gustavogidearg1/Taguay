{{-- Campos de una categoría de hacienda. Variables: $c (Categoria o null) y $sufijo (para ids únicos). --}}
<div class="mb-3">
    <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
    <input type="text" name="nombre" class="form-control @error('nombre') is-invalid @enderror"
           value="{{ $c ? $c->nombre : old('nombre') }}" required maxlength="200" placeholder="Ej.: Vaca">
    @error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
    <div class="form-text">Como se va a ver al cargar un movimiento: Novillito, Ternera, Vaca, Toro…</div>
</div>

<div class="mb-3">
    <label class="form-label fw-semibold">Grupo</label>
    <input type="text" name="grupo" class="form-control" list="gruposCategoria"
           value="{{ $c ? $c->grupo : old('grupo') }}" maxlength="60" placeholder="Ej.: Vacas">
    <div class="form-text">Agrupa categorías parecidas en los reportes. Elegí uno de la lista o escribí otro.</div>
</div>

<div class="row g-3 mb-3">
    <div class="col-7">
        <label class="form-label fw-semibold">Código Finnegans</label>
        <input type="text" name="codigo" class="form-control" value="{{ $c ? $c->codigo : old('codigo') }}" maxlength="30" placeholder="Ej.: NTOS">
        <div class="form-text">Opcional. El código del producto en Finnegans, para cruzar los datos.</div>
    </div>
    <div class="col-5">
        <label class="form-label fw-semibold">Orden</label>
        <input type="number" name="orden" class="form-control" value="{{ $c ? $c->orden : old('orden', 0) }}" min="0" max="9999">
        <div class="form-text">Menor número, primero.</div>
    </div>
</div>

<div class="form-check mb-3">
    <input class="form-check-input" type="checkbox" name="activo" value="1" id="activo_{{ $sufijo }}" @checked($c ? $c->activo : true)>
    <label class="form-check-label" for="activo_{{ $sufijo }}">Activa</label>
    <div class="form-text">Si la destildás, deja de aparecer en las cargas pero se conserva el historial.</div>
</div>

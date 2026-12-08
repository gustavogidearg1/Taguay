{{-- Campos de un depósito ganadero. Variables: $d (Deposito o null), $sufijo, $establecimientos. --}}
<div class="mb-3">
    <label class="form-label fw-semibold">Establecimiento <span class="text-danger">*</span></label>
    <select name="establecimiento_id" class="form-select @error('establecimiento_id') is-invalid @enderror" required>
        <option value="">Seleccionar…</option>
        @foreach ($establecimientos as $e)
            <option value="{{ $e->id }}" @selected((string) ($d ? $d->establecimiento_id : old('establecimiento_id')) === (string) $e->id)>{{ $e->nombre }}</option>
        @endforeach
    </select>
    <div class="form-text">El campo donde está el depósito.</div>
</div>

<div class="mb-3">
    <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
    <input type="text" name="nombre" class="form-control @error('nombre') is-invalid @enderror"
           value="{{ $d ? $d->nombre : old('nombre') }}" required maxlength="100" placeholder="Ej.: Corral 3">
    @error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
    <div class="form-text">Como lo conocen en el campo. No se puede repetir dentro del mismo establecimiento.</div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6">
        <label class="form-label fw-semibold">Superficie (ha)</label>
        <input type="number" step="0.01" min="0" name="superficie_ha" class="form-control" value="{{ $d ? $d->superficie_ha : old('superficie_ha') }}">
        <div class="form-text">Opcional. Sirve para calcular la carga (cabezas por hectárea).</div>
    </div>
    <div class="col-6">
        <label class="form-label fw-semibold">Código Finnegans</label>
        <input type="text" name="codfinneg" class="form-control" value="{{ $d ? $d->codfinneg : old('codfinneg') }}" maxlength="30">
        <div class="form-text">Opcional. El id del depósito en Finnegans.</div>
    </div>
</div>

<div class="mb-3">
    <label class="form-label fw-semibold">Observación</label>
    <input type="text" name="observacion" class="form-control" value="{{ $d ? $d->observacion : old('observacion') }}" maxlength="255">
</div>

<div class="form-check mb-3">
    <input class="form-check-input" type="checkbox" name="activo" value="1" id="activo_{{ $sufijo }}" @checked($d ? $d->activo : true)>
    <label class="form-check-label" for="activo_{{ $sufijo }}">Activo</label>
    <div class="form-text">Si lo destildás, deja de aparecer en las cargas pero se conserva el historial.</div>
</div>

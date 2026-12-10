{{-- Precio de una compra o de una venta: por kilo o el importe total (con uno alcanza; el otro se calcula).
     Variables: $id (sufijo de los ids: Ingreso | Salida), $titulo, $ayuda --}}
<div class="precio-caja" data-precio="{{ $id }}">
    <div class="fw-semibold mb-2"><i class="fa-solid fa-dollar-sign text-success me-1"></i> {{ $titulo }}</div>
    <div class="row g-3">
        <div class="col-6">
            <label class="form-label" for="precioKg{{ $id }}">Precio por kg</label>
            <div class="input-group input-group-lg">
                <span class="input-group-text">$</span>
                <input type="number" name="precio_kg" id="precioKg{{ $id }}" class="form-control" value="{{ old('precio_kg') }}" min="0" step="0.01" inputmode="decimal">
            </div>
        </div>
        <div class="col-6">
            <label class="form-label" for="importe{{ $id }}">o importe total</label>
            <div class="input-group input-group-lg">
                <span class="input-group-text">$</span>
                <input type="number" name="importe" id="importe{{ $id }}" class="form-control" value="{{ old('importe') }}" min="0" step="0.01" inputmode="decimal">
            </div>
        </div>
    </div>
    <div class="form-text" id="resultadoPrecio{{ $id }}">{{ $ayuda }}</div>
</div>

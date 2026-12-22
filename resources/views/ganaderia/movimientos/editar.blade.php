@extends('layouts.app')

@section('title', 'Editar movimiento')

@php
    use App\Support\Ganaderia;
    $num = fn ($v) => $v === null ? '' : (float) $v;
    $tipo = $m->tipo;
    [$icono] = Ganaderia::TIPOS_ESTILO[$tipo] ?? ['fa-circle'];
    // Traslado, división o cambio de categoría (la venta con pesada de carga tiene además un ajuste de peso automático)
    $doble = $renglones->count() > 1 && $tipo !== 'salida';
    $conDocs = in_array($tipo, ['ingreso', 'apertura', 'salida'], true);
    $conPrecio = $tipo === 'apertura'
        || ($tipo === 'ingreso' && in_array($m->subtipo, Ganaderia::INGRESOS_CON_PRECIO, true))
        || $tipo === 'salida';
    $tropas = $renglones->pluck('tropa.codigo')->unique()->implode(' y ');
@endphp

@section('content')
<div class="page-wrap editar-wrap">
    <div class="card mat-card">
        <div class="card-header header-mint py-3">
            <div class="mat-header">
                <h3 class="mat-title"><i class="fa-solid {{ $icono }} me-2"></i> Editar movimiento: {{ $m->tipo_label }}</h3>
                <div class="ms-auto"><a href="{{ route('ganaderia.movimientos.show', $m) }}" class="btn btn-outline-secondary btn-mat">Volver</a></div>
            </div>
        </div>

        <div class="card-body">
            @include('ganaderia.abm._avisos')
            @include('ganaderia._registro_carga', ['registro' => $m])

            @if ($doble)
                <div class="alert alert-info small d-flex gap-2"><i class="fa-solid fa-circle-info mt-1"></i>
                    <div>Este movimiento tiene dos renglones ({{ $tropas }}). Se pueden corregir la <strong>fecha</strong> y la <strong>observación</strong>, y se cambian en los dos.
                    Para cambiar las cabezas o el destino hay que anularlo y cargarlo de nuevo.</div>
                </div>
            @elseif (! $cantidades && in_array($tipo, ['ingreso', 'apertura', 'mortandad', 'ajuste', 'salida'], true))
                <div class="alert alert-warning small d-flex gap-2"><i class="fa-solid fa-lock mt-1"></i>
                    <div>Las <strong>cabezas</strong> y los <strong>kilos</strong> no se pueden cambiar:
                        @if ($tipo === 'salida') en una venta o salida se calcularon con el peso de la tropa y pueden tener una pesada de carga.
                        @else después de este movimiento la tropa tuvo otros, que se calcularon con estas cantidades.
                        @endif
                        Para cambiarlas hay que anularlo y cargarlo de nuevo (primero los movimientos posteriores). El resto de los datos sí se corrige acá.</div>
                </div>
            @endif

            <form action="{{ route('ganaderia.movimientos.update', $m) }}" method="POST" autocomplete="off">
                @csrf @method('PUT')

                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Fecha <span class="text-danger">*</span></label>
                        <input type="date" name="fecha" class="form-control @error('fecha') is-invalid @enderror" value="{{ old('fecha', $m->fecha->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                        <div class="form-text">Entre el movimiento anterior y el siguiente de la tropa.</div>
                    </div>

                    {{-- Cabezas y kilos --}}
                    @if ($cantidades)
                        @if (in_array($tipo, ['ingreso', 'apertura'], true))
                            <div class="col-6 col-md-4">
                                <label class="form-label fw-semibold">Cabezas <span class="text-danger">*</span></label>
                                <input type="number" name="cabezas" class="form-control @error('cabezas') is-invalid @enderror" value="{{ old('cabezas', $m->cabezas) }}" min="1" step="1" required>
                            </div>
                            <div class="col-6 col-md-4">
                                <label class="form-label fw-semibold">Kilos</label>
                                <input type="number" name="kilos" class="form-control @error('kilos') is-invalid @enderror" value="{{ old('kilos', $num($m->kilos)) }}" min="0" step="0.01">
                                <div class="form-text">El total de la tropa.</div>
                            </div>
                        @elseif ($tipo === 'mortandad')
                            <div class="col-6 col-md-4">
                                <label class="form-label fw-semibold">Cabezas muertas <span class="text-danger">*</span></label>
                                <input type="number" name="cabezas" class="form-control @error('cabezas') is-invalid @enderror" value="{{ old('cabezas', abs($m->cabezas)) }}" min="1" step="1" required>
                                <div class="form-text">Los kilos se recalculan con el peso promedio.</div>
                            </div>
                        @elseif ($tipo === 'ajuste')
                            <div class="col-6 col-md-4">
                                <label class="form-label fw-semibold">Cabezas (±)</label>
                                <input type="number" name="cabezas" class="form-control @error('cabezas') is-invalid @enderror" value="{{ old('cabezas', $m->cabezas) }}" step="1">
                                <div class="form-text">Con signo: −2 resta dos.</div>
                            </div>
                            <div class="col-6 col-md-4">
                                <label class="form-label fw-semibold">Kilos (±)</label>
                                <input type="number" name="kilos" class="form-control @error('kilos') is-invalid @enderror" value="{{ old('kilos', $num($m->kilos)) }}" step="0.01">
                            </div>
                        @endif
                    @elseif (! $doble)
                        <div class="col-6 col-md-4">
                            <label class="form-label fw-semibold">Cabezas</label>
                            <input type="text" class="form-control" value="{{ number_format($m->cabezas, 0, ',', '.') }}" readonly>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label fw-semibold">Kilos</label>
                            <input type="text" class="form-control" value="{{ number_format((float) $m->kilos, 0, ',', '.') }}" readonly>
                        </div>
                    @endif

                    {{-- Mortandad: causa --}}
                    @if ($tipo === 'mortandad')
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">Causa <span class="text-danger">*</span></label>
                            <select name="causa_mortandad_id" class="form-select @error('causa_mortandad_id') is-invalid @enderror" required>
                                @foreach ($causas as $c)
                                    <option value="{{ $c->id }}" @selected((string) old('causa_mortandad_id', $m->causa_mortandad_id) === (string) $c->id)>{{ $c->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    {{-- Salida: tipo, cliente y destino --}}
                    @if ($tipo === 'salida')
                        <div class="col-12 col-md-8">
                            <label class="form-label fw-semibold">Tipo de salida <span class="text-danger">*</span></label>
                            <select name="subtipo" id="subtipoSalida" class="form-select @error('subtipo') is-invalid @enderror" required>
                                @foreach ($tiposSalida as $k => $label)
                                    <option value="{{ $k }}" @selected(old('subtipo', $m->subtipo) === $k)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            @include('ganaderia._buscar_organizacion', ['campo' => 'cliente_id', 'valor' => $m->cliente_id, 'etiqueta' => 'Cliente', 'ayuda' => 'Opcional. A quién se le vendió.'])
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">Destino</label>
                            <input type="text" name="destino" class="form-control form-control-lg" value="{{ old('destino', $m->destino) }}" maxlength="200">
                        </div>
                    @endif

                    {{-- Ingreso y apertura: vendedor --}}
                    @if (in_array($tipo, ['ingreso', 'apertura'], true))
                        <div class="col-12 col-md-6">
                            @include('ganaderia._buscar_organizacion', ['campo' => 'vendedor_id', 'valor' => $m->vendedor_id, 'etiqueta' => 'Vendedor', 'ayuda' => 'Opcional. A quién se le compró.'])
                        </div>
                    @endif

                    @if ($conDocs)
                        <div class="col-12 col-md-6">
                            @include('ganaderia._buscar_organizacion', ['campo' => 'consignatario_id', 'valor' => $m->consignatario_id, 'etiqueta' => 'Consignatario', 'ayuda' => 'Opcional.'])
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">Transportista</label>
                            <input type="text" name="transportista" class="form-control" value="{{ old('transportista', $m->transportista) }}" maxlength="100">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">Patente</label>
                            <input type="text" name="patente" class="form-control" value="{{ old('patente', $m->patente) }}" maxlength="50" style="text-transform: uppercase">
                        </div>
                        <div class="col-5 col-md-4">
                            <label class="form-label fw-semibold">Documento</label>
                            <select name="documento_tipo" class="form-select">
                                <option value="">—</option>
                                @foreach ($documentos as $doc)
                                    <option value="{{ $doc }}" @selected(old('documento_tipo', $m->documento_tipo) === $doc)>{{ $doc }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-7 col-md-8">
                            <label class="form-label fw-semibold">Número</label>
                            <input type="text" name="documento_numero" class="form-control" value="{{ old('documento_numero', $m->documento_numero) }}" maxlength="60">
                        </div>
                    @endif

                    @if ($conPrecio)
                        <div class="col-12" id="cajaPrecio">
                            <div class="precio-edit">
                                <div class="fw-semibold mb-2"><i class="fa-solid fa-dollar-sign text-success me-1"></i> {{ $tipo === 'salida' ? 'Precio de venta' : 'Precio de compra' }}</div>
                                <div class="row g-3">
                                    <div class="col-6">
                                        <label class="form-label">Precio por kg</label>
                                        <div class="input-group"><span class="input-group-text">$</span>
                                            <input type="number" name="precio_kg" class="form-control @error('precio_kg') is-invalid @enderror" value="{{ old('precio_kg', $num($m->precio_kg)) }}" min="0" step="0.01"></div>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">o importe total</label>
                                        <div class="input-group"><span class="input-group-text">$</span>
                                            <input type="number" name="importe" class="form-control @error('importe') is-invalid @enderror" value="{{ old('importe', $m->precio_kg === null ? $num($m->importe) : '') }}" min="0" step="0.01" placeholder="{{ $m->importe !== null ? number_format((float) $m->importe, 0, ',', '.') : '' }}"></div>
                                    </div>
                                </div>
                                <div class="form-text">Si escribís el importe, el precio por kg se calcula solo con los kilos del movimiento. Vacíos = sin precio.</div>
                            </div>
                        </div>
                    @endif

                    <div class="col-12">
                        <label class="form-label fw-semibold">Observación @if ($tipo === 'ajuste') <span class="text-danger">*</span> @endif</label>
                        <textarea name="observacion" rows="3" class="form-control @error('observacion') is-invalid @enderror" maxlength="2000" @required($tipo === 'ajuste')>{{ old('observacion', $m->observacion) }}</textarea>
                        @if ($tipo === 'ajuste') <div class="form-text">El motivo del ajuste.</div> @endif
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('ganaderia.movimientos.show', $m) }}" class="btn btn-outline-secondary btn-mat">Cancelar</a>
                    <button class="btn btn-success btn-mat"><i class="fa-solid fa-floppy-disk me-1"></i> Guardar cambios</button>
                </div>
            </form>

            {{-- Anular: borra el movimiento y el stock vuelve a como estaba antes --}}
            <div class="zona-anular mt-4">
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <div class="flex-fill">
                        <div class="fw-semibold text-danger"><i class="fa-solid fa-ban me-1"></i> Anular movimiento</div>
                        @if ($puedeAnular)
                            <div class="small text-muted">Se borra del historial y el stock de la tropa vuelve a como estaba antes. @if ($renglones->count() > 1) Se anulan los dos renglones{{ $tipo === 'salida' ? ' (la venta y su ajuste de peso)' : '' }}. @endif No se puede deshacer.</div>
                        @else
                            <div class="small text-muted">No se puede anular: la tropa tiene movimientos posteriores. Primero hay que anular los más recientes, para que el historial no quede inconsistente.</div>
                        @endif
                    </div>
                    <form action="{{ route('ganaderia.movimientos.destroy', $m) }}" method="POST"
                          onsubmit="return confirm('¿Anular este movimiento? Se borra del historial y el stock vuelve a como estaba antes. No se puede deshacer.')">
                        @csrf @method('DELETE')
                        <button class="btn btn-outline-danger btn-mat" @disabled(! $puedeAnular)><i class="fa-solid fa-ban me-1"></i> Anular</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .precio-edit { border: 1px solid #badcc4; background: #f3faf5; border-radius: 12px; padding: 14px 16px; }
    .zona-anular { border: 1px solid #f1c2c7; background: #fdf3f4; border-radius: 12px; padding: 14px 16px; }
</style>

@if ($tipo === 'salida')
<script>
    // El precio solo corresponde a las ventas (a frigorífico o a consignatario)
    document.addEventListener('DOMContentLoaded', () => {
        const sel = document.getElementById('subtipoSalida');
        const caja = document.getElementById('cajaPrecio');
        const conPrecio = @json($salidasConPrecio);
        const ver = () => { caja.hidden = !conPrecio.includes(sel.value); };
        sel.addEventListener('change', ver);
        ver();
    });
</script>
@endif
@include('ganaderia._buscar_organizacion_script')
@endsection

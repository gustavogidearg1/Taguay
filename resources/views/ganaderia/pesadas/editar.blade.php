@extends('layouts.app')

@section('title', 'Corregir pesada')

@php
    $num = fn ($v) => $v === null ? '' : (float) $v;
    $bloqueado = $otrosPosteriores->isNotEmpty();
    $primero = $otrosPosteriores->first();
@endphp

@section('content')
<div class="page-wrap editar-wrap">
    <div class="card mat-card">
        <div class="card-header header-mint py-3">
            <div class="mat-header">
                <h3 class="mat-title"><i class="fa-solid fa-weight-scale me-2"></i> Corregir pesada</h3>
                <div class="ms-auto"><a href="{{ route('ganaderia.tropas.show', $p->tropa_id) }}" class="btn btn-outline-secondary btn-mat">Volver</a></div>
            </div>
        </div>

        <div class="card-body">
            @include('ganaderia.abm._avisos')
            @include('ganaderia._registro_carga', ['registro' => $p])

            @if ($bloqueado)
                <div class="alert alert-warning d-flex gap-2 align-items-start">
                    <i class="fa-solid fa-lock mt-1"></i>
                    <div>
                        Después de esta pesada hubo otros movimientos ({{ \App\Support\Ganaderia::TIPOS[$primero->tipo] ?? $primero->tipo }} del {{ $primero->fecha->format('d/m/Y') }})
                        que se calcularon con este peso. Por eso solo se pueden corregir la <strong>fecha</strong> y la <strong>observación</strong>.
                        Para cambiar los kilos hay que eliminar primero esos movimientos.
                    </div>
                </div>
            @else
                <p class="text-muted small">
                    Al guardar se recalculan el <strong>peso de la tropa</strong>, la <strong>GMD</strong> y el costo por kilo producido.
                    Si después hubo otra pesada, su promedio no cambia: se ajusta sola.
                </p>
            @endif

            <form action="{{ route('ganaderia.pesadas.update', $p) }}" method="POST" autocomplete="off">
                @csrf @method('PUT')

                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Fecha <span class="text-danger">*</span></label>
                        <input type="date" name="fecha" class="form-control @error('fecha') is-invalid @enderror" value="{{ old('fecha', $p->fecha->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                        <div class="form-text">Entre el movimiento anterior y el siguiente de la tropa.</div>
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label fw-semibold">Cabezas pesadas <span class="text-danger">*</span></label>
                        <input type="number" name="cabezas" id="cabezasE" class="form-control @error('cabezas') is-invalid @enderror" value="{{ old('cabezas', $p->cabezas_pesadas) }}" min="1" max="{{ $p->cabezas_tropa }}" step="1" required @readonly($bloqueado)>
                        <div class="form-text">La tropa tenía {{ number_format($p->cabezas_tropa, 0, ',', '.') }} cabezas.</div>
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label fw-semibold">Kilos de balanza <span class="text-danger">*</span></label>
                        <input type="number" name="kilos" id="kilosE" class="form-control @error('kilos') is-invalid @enderror" value="{{ old('kilos', $num($p->kilos_balanza)) }}" min="1" step="0.01" required @readonly($bloqueado)>
                        <div class="form-text">El total de las cabezas pesadas.</div>
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label fw-semibold">Desbaste (%)</label>
                        <input type="number" name="desbaste_pct" id="desbasteE" class="form-control @error('desbaste_pct') is-invalid @enderror" value="{{ old('desbaste_pct', $num($p->desbaste_pct)) }}" min="0" max="20" step="0.1" placeholder="Opcional" @readonly($bloqueado)>
                    </div>
                    <div class="col-12 col-md-8 d-flex align-items-end">
                        <div class="registro-carga w-100 small" id="resultadoE"></div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Observación</label>
                        <textarea name="observacion" class="form-control" rows="2" maxlength="2000">{{ old('observacion', $p->observacion) }}</textarea>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 justify-content-end mt-4">
                    <a href="{{ route('ganaderia.tropas.show', $p->tropa_id) }}" class="btn btn-outline-secondary btn-mat">Cancelar</a>
                    <button class="btn btn-success btn-mat"><i class="fa-solid fa-floppy-disk me-1"></i> Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const cab = document.getElementById('cabezasE');
    const kil = document.getElementById('kilosE');
    const des = document.getElementById('desbasteE');
    const salida = document.getElementById('resultadoE');
    const antes = {{ (float) $p->peso_promedio }};
    const formato = (v, d = 0) => Number(v).toLocaleString('es-AR', { minimumFractionDigits: d, maximumFractionDigits: d });

    // Promedio por cabeza con lo que está escrito, comparado con el que tenía
    function calcular() {
        const c = parseInt(cab.value || '0', 10), k = parseFloat(kil.value || '0'), d = parseFloat(des.value || '0');
        if (!c || !k) { salida.textContent = ''; return; }
        const prom = k * (1 - d / 100) / c;
        const dif = prom - antes;
        salida.innerHTML = '<strong>' + formato(prom, 1) + ' kg por cabeza</strong>'
            + (Math.abs(dif) >= 0.05 ? ' <span class="text-muted">(antes ' + formato(antes, 1) + ' kg, ' + (dif > 0 ? '+' : '') + formato(dif, 1) + ')</span>' : ' <span class="text-muted">(sin cambios)</span>');
    }
    [cab, kil, des].forEach(el => el.addEventListener('input', calcular));
    calcular();
});
</script>
@endsection

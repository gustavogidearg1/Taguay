@extends('layouts.app')

@section('title', 'Movimiento de hacienda')

@php
    use App\Support\Ganaderia;
    $n = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
    $signo = fn ($v, $d = 0) => ($v > 0 ? '+' : '') . number_format((float) $v, $d, ',', '.');
    [$icono, $color] = Ganaderia::TIPOS_ESTILO[$m->tipo] ?? ['fa-circle', 'secondary'];
    $verTropa = fn ($t) => $t && auth()->user()->puedeVerEstablecimiento($t->establecimiento_id);
    // Datos que se muestran solo si tienen valor
    $datos = array_filter([
        ($m->tipo === 'salida' ? 'Tipo de salida' : 'Origen') =>$m->subtipo && $m->subtipo !== 'peso' ? $m->subtipo_label : null,
        'Causa de muerte' => $m->causaMortandad->nombre ?? null,
        'Vendedor' => $m->vendedor->name ?? null,
        'Consignatario' => $m->consignatario->name ?? null,
        'Cliente' => $m->cliente->name ?? null,
        'Destino' => $m->destino,
        'Transportista' => $m->transportista,
        'Patente' => $m->patente,
        'Documento' => $m->documento_numero ? trim(($m->documento_tipo ?: 'Documento') . ' ' . $m->documento_numero) : null,
        ($m->tipo === 'salida' ? 'Venta' : 'Compra') => $m->importe !== null ? '$ ' . $n($m->importe) . ($m->precio_kg !== null ? ' ($ ' . $n($m->precio_kg, 2) . ' por kg)' : '') : null,
    ], fn ($v) => $v !== null && $v !== '');
@endphp

@section('content')
<div class="page-wrap editar-wrap">
    <div class="card mat-card">
        <div class="card-header header-mint py-3">
            <div class="mat-header">
                <h3 class="mat-title"><i class="fa-solid {{ $icono }} me-2"></i> {{ $m->tipo_label }}</h3>
                <div class="ms-auto d-flex flex-wrap gap-2">
                    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('ganaderia.movimientos.index') }}" class="btn btn-outline-secondary btn-mat">Volver</a>
                    @include('ganaderia._imprimir')
                    @role('admin')
                        <a href="{{ route('ganaderia.movimientos.edit', $m) }}" class="btn btn-primary btn-mat"><i class="fa-solid fa-pen me-1"></i> Editar</a>
                    @endrole
                </div>
            </div>
        </div>

        <div class="card-body">
            @include('ganaderia.abm._avisos')
            @include('ganaderia._registro_carga', ['registro' => $m])

            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3"><div class="mov-kpi"><div class="small text-muted">FECHA</div><div class="fs-5 fw-semibold">{{ $m->fecha->format('d/m/Y') }}</div></div></div>
                <div class="col-6 col-md-3"><div class="mov-kpi"><div class="small text-muted">CABEZAS</div>
                    <div class="fs-5 fw-semibold {{ $m->cabezas > 0 ? 'text-success' : ($m->cabezas < 0 ? 'text-danger' : '') }}">{{ $m->cabezas != 0 ? $signo($m->cabezas) : '—' }}</div></div></div>
                <div class="col-6 col-md-3"><div class="mov-kpi"><div class="small text-muted">KILOS</div><div class="fs-5 fw-semibold">{{ $signo($m->kilos) }}</div></div></div>
                <div class="col-6 col-md-3"><div class="mov-kpi"><div class="small text-muted">KG POR CABEZA</div>
                    <div class="fs-5 fw-semibold">{{ $m->cabezas != 0 ? $n(abs($m->kilos / $m->cabezas), 1) : ($m->pesada ? $n($m->pesada->peso_promedio, 1) : '—') }}</div></div></div>
            </div>

            <dl class="row mov-datos mb-0">
                <dt class="col-5 col-md-3">Tropa</dt>
                <dd class="col-7 col-md-9">
                    @if ($verTropa($m->tropa)) <a href="{{ route('ganaderia.tropas.show', $m->tropa_id) }}" class="fw-semibold">{{ $m->tropa->codigo }}</a> @else <strong>{{ $m->tropa->codigo ?? '—' }}</strong> @endif
                    · {{ $m->categoria->nombre ?? '' }}
                </dd>
                <dt class="col-5 col-md-3">Depósito</dt>
                <dd class="col-7 col-md-9">{{ $m->deposito->nombre ?? '—' }} ({{ $m->establecimiento->nombre ?? '—' }})</dd>
                @if ($m->tropaRelacionada)
                    <dt class="col-5 col-md-3">{{ $m->cabezas > 0 ? 'Viene de la tropa' : 'Pasa a la tropa' }}</dt>
                    <dd class="col-7 col-md-9">
                        @if ($verTropa($m->tropaRelacionada)) <a href="{{ route('ganaderia.tropas.show', $m->tropaRelacionada) }}">{{ $m->tropaRelacionada->codigo }}</a> @else {{ $m->tropaRelacionada->codigo }} (en otro establecimiento) @endif
                    </dd>
                @endif
                @if ($m->pesada)
                    <dt class="col-5 col-md-3">{{ $m->pesada->tipo_label }}</dt>
                    <dd class="col-7 col-md-9">
                        {{ $n($m->pesada->cabezas_pesadas) }} cabezas, {{ $n($m->pesada->kilos_balanza) }} kg de balanza{{ $m->pesada->desbaste_pct > 0 ? ' (desbaste ' . $n($m->pesada->desbaste_pct, 1) . ' %)' : '' }}
                        → <strong>{{ $n($m->pesada->peso_promedio, 1) }} kg por cabeza</strong>
                    </dd>
                @endif
                @foreach ($datos as $etiqueta => $valor)
                    <dt class="col-5 col-md-3">{{ $etiqueta }}</dt>
                    <dd class="col-7 col-md-9">{{ $valor }}</dd>
                @endforeach
                <dt class="col-5 col-md-3">Observación</dt>
                <dd class="col-7 col-md-9" style="white-space: pre-line">{{ $m->observacion ?: '—' }}</dd>
                <dt class="col-5 col-md-3">Origen de la carga</dt>
                <dd class="col-7 col-md-9">{{ Ganaderia::ORIGENES_CARGA[$m->origen_carga] ?? $m->origen_carga }}</dd>
            </dl>

            @if ($renglones->count() > 1)
                <h6 class="fw-bold mt-3 mb-2">Renglones del movimiento</h6>
                <p class="small text-muted mb-2">
                    @if ($m->tipo === 'salida' || $m->subtipo === 'peso')
                        La venta se cargó con los kilos de la balanza: antes de restar las cabezas, el sistema corrigió el peso de la tropa con un ajuste automático.
                    @else
                        Este movimiento tiene dos renglones que se compensan: uno resta y el otro suma.
                    @endif
                </p>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light"><tr><th>Tropa</th><th>Depósito</th><th>Categoría</th><th class="text-end">Cabezas</th><th class="text-end">Kilos</th></tr></thead>
                        <tbody>
                            @foreach ($renglones as $r)
                                <tr @class(['table-success' => $r->id === $m->id])>
                                    <td>{{ $r->tropa->codigo ?? '—' }} @if ($r->tipo !== $m->tipo) <span class="small text-muted">({{ $r->tipo_label }})</span> @endif</td>
                                    <td>{{ $r->deposito->nombre ?? '—' }} <span class="small text-muted">({{ $r->deposito->establecimiento->nombre ?? '' }})</span></td>
                                    <td>{{ $r->categoria->nombre ?? '' }}</td>
                                    <td class="text-end">{{ $r->cabezas != 0 ? $signo($r->cabezas) : '—' }}</td>
                                    <td class="text-end">{{ $signo($r->kilos) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

<style>
    .mov-kpi { border: 1px solid #e3e9e5; border-radius: 14px; padding: 10px 14px; background: #fff; height: 100%; }
    .mov-datos dt { font-weight: 600; color: #495057; }
    .mov-datos dd { margin-bottom: .5rem; }
</style>
@endsection

@extends('layouts.app')

@section('title', 'Entrega de alimento')

@php
    use App\Support\Ganaderia;
    use Carbon\Carbon;
    $n = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
    $al = $a->alimento;
    // Precio del catálogo hoy, para comparar con el que se usó en la entrega
    $precioCatalogo = $al && $al->precio !== null ? (float) $al->precio : null;
    $difPrecio = $precioCatalogo !== null && $a->precio_unitario !== null && round($precioCatalogo, 2) !== round((float) $a->precio_unitario, 2);
    // Totales del historial de la tropa
    $kgTotal = (float) $historial->sum('kilos');
    $importeTotal = (float) $historial->sum('importe');
    $sinPrecio = $historial->whereNull('importe')->count();
@endphp

@section('content')
<div class="page-wrap ali-wrap">
    @include('ganaderia.abm._avisos')

    <div class="card mat-card mb-3">
        <div class="card-header header-mint py-3">
            <div class="mat-header">
                <h3 class="mat-title"><i class="fa-solid fa-wheat-awn me-2"></i> {{ $al->nombre ?? 'Entrega de alimento' }}</h3>
                <div class="ms-auto d-flex flex-wrap gap-2">
                    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('ganaderia.alimentacion.index') }}" class="btn btn-outline-secondary btn-mat">Volver</a>
                    @include('ganaderia._imprimir')
                    @if ($tropa->estado === 'activa')
                        <a href="{{ route('ganaderia.movimientos.create', ['tipo' => 'alimentacion', 'tropa' => $tropa->id]) }}" class="btn btn-success btn-mat"><i class="fa-solid fa-plus me-1"></i> Cargar alimentación</a>
                    @endif
                    @role('admin')
                        <a href="{{ route('ganaderia.alimentacion.edit', $a) }}" class="btn btn-primary btn-mat"><i class="fa-solid fa-pen me-1"></i> Editar</a>
                    @endrole
                </div>
            </div>
        </div>

        <div class="card-body">
            @include('ganaderia._registro_carga', ['registro' => $a])

            {{-- Lo principal de la entrega --}}
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3"><div class="ali-kpi"><div class="kpi-tit">FECHA</div><div class="kpi-val">{{ $a->fecha->format('d/m/Y') }}</div>
                    <div class="kpi-sub">{{ $al->tipo_label ?? '' }}</div></div></div>
                <div class="col-6 col-md-3"><div class="ali-kpi"><div class="kpi-tit">CANTIDAD</div><div class="kpi-val">{{ $a->cantidad_texto }}</div>
                    <div class="kpi-sub">{{ $a->kilos !== null && $a->unidad !== 'kg' ? $n($a->kilos) . ' kg de alimento' : ($a->kilos === null ? 'Sin equivalencia en kg' : 'Kilos de alimento') }}</div></div></div>
                <div class="col-6 col-md-3"><div class="ali-kpi"><div class="kpi-tit">KG POR CABEZA</div>
                    <div class="kpi-val">{{ $a->kilos_por_cabeza !== null ? $n($a->kilos_por_cabeza, 1) . ' kg' : '—' }}</div>
                    <div class="kpi-sub">Entre {{ $n($a->cabezas_tropa) }} cabezas que tenía la tropa</div></div></div>
                <div class="col-6 col-md-3"><div class="ali-kpi"><div class="kpi-tit">IMPORTE</div>
                    @if ($a->importe !== null)
                        <div class="kpi-val">$ {{ $n($a->importe) }}</div>
                        <div class="kpi-sub">{{ $a->cabezas_tropa > 0 ? '$ ' . $n($a->importe / $a->cabezas_tropa) . ' por cabeza' : '' }}</div>
                    @else
                        <div class="kpi-val">—</div><div class="kpi-sub"><span class="badge bg-warning text-dark">Sin precio</span></div>
                    @endif
                </div></div>
            </div>

            <div class="row g-4">
                {{-- El alimento --}}
                <div class="col-12 col-lg-6">
                    <h6 class="fw-semibold mb-2"><i class="fa-solid fa-seedling text-success me-1"></i> Alimento y precio</h6>
                    <dl class="row mb-0 ali-datos">
                        <dt class="col-5">Alimento</dt>
                        <dd class="col-7">{{ $al->nombre ?? '—' }}<div class="small text-muted">{{ $al->tipo_label ?? '' }}</div></dd>
                        @if ($a->unidad !== 'kg' && $a->unidad !== 'tn' && $al && $al->kg_por_unidad)
                            <dt class="col-5">Kilos por {{ $a->unidad }}</dt>
                            <dd class="col-7">{{ $n($al->kg_por_unidad) }} kg</dd>
                        @endif
                        <dt class="col-5">Precio de la entrega</dt>
                        <dd class="col-7">{{ $a->precio_unitario !== null ? '$ ' . $n($a->precio_unitario, 2) . ' por ' . $a->unidad : '—' }}</dd>
                        @if ($precioCatalogo !== null)
                            <dt class="col-5">Precio del catálogo hoy</dt>
                            <dd class="col-7">
                                $ {{ $n($precioCatalogo, 2) }} por {{ $al->unidad }}{{ $al->precio_fecha ? ' (desde el ' . $al->precio_fecha->format('d/m/Y') . ')' : '' }}
                                @if ($difPrecio) <div class="small text-muted">La entrega conserva el precio de ese día: un cambio en el catálogo no la modifica.</div> @endif
                            </dd>
                        @endif
                        <dt class="col-5">Observación</dt>
                        <dd class="col-7">{{ $a->observacion ?: '—' }}</dd>
                    </dl>
                </div>

                {{-- Lo que dice la tropa sobre la alimentación --}}
                <div class="col-12 col-lg-6">
                    <h6 class="fw-semibold mb-2"><i class="fa-solid fa-scale-balanced text-success me-1"></i> Eficiencia de la tropa</h6>
                    <div class="ali-caja caja-neutra mb-2">
                        <div class="d-flex justify-content-between"><span>Conversión alimenticia</span>
                            <strong>{{ $indicadores['conversion'] !== null ? $n($indicadores['conversion'], 1) . ' kg' : '—' }}</strong></div>
                        <div class="small text-muted">{{ $indicadores['conversion'] !== null ? 'Kilos de alimento por cada kilo de carne producido.' : 'Hacen falta entregas en kg y al menos una pesada.' }}</div>
                    </div>
                    <div class="ali-caja caja-neutra">
                        <div class="d-flex justify-content-between"><span>Costo por kg producido</span>
                            <strong>{{ $indicadores['costo_kg_producido'] !== null ? '$ ' . $n($indicadores['costo_kg_producido'], 2) : '—' }}</strong></div>
                        <div class="small text-muted">(Sanidad + alimentación) ÷ {{ $n($indicadores['kg_producidos']) }} kg ganados.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- La tropa hoy --}}
    <div class="card mat-card mb-3">
        <div class="card-header bg-white py-3">
            <div class="mat-header">
                <h5 class="mb-0"><i class="fa-solid fa-layer-group text-success me-2"></i> La tropa {{ $tropa->codigo }} hoy</h5>
                <a href="{{ route('ganaderia.tropas.show', $tropa) }}" class="btn btn-outline-secondary btn-mat btn-sm ms-auto">Ver la ficha</a>
            </div>
        </div>
        <div class="card-body">
            <div class="small text-muted mb-3">
                {{ $tropa->nombre ? $tropa->nombre . ' · ' : '' }}{{ $tropa->categoria->nombre ?? '' }} · {{ $tropa->deposito->nombre ?? '—' }} ({{ $tropa->establecimiento->nombre ?? '—' }})
                · {{ Ganaderia::TENENCIAS[$tropa->tenencia] ?? $tropa->tenencia }}{{ $tropa->propietario ? ' de ' . $tropa->propietario->name : '' }}
                @if ($tropa->estado !== 'activa') · <span class="badge bg-secondary">Cerrada</span> @endif
            </div>
            <div class="row g-3">
                <div class="col-6 col-md-3"><div class="ali-kpi"><div class="kpi-tit">CABEZAS</div><div class="kpi-val">{{ $n($cabezas) }}</div>
                    <div class="kpi-sub">{{ $n($kilos) }} kg en total</div></div></div>
                <div class="col-6 col-md-3"><div class="ali-kpi"><div class="kpi-tit">ÚLTIMO PESO</div>
                    <div class="kpi-val">{{ $peso['ultimo_peso'] !== null ? $n($peso['ultimo_peso'], 1) . ' kg' : ($cabezas > 0 ? $n($kilos / $cabezas, 1) . ' kg' : '—') }}</div>
                    <div class="kpi-sub">{{ $peso['ultima_fecha'] ? 'Pesada del ' . Carbon::parse($peso['ultima_fecha'])->format('d/m/Y') : 'Sin pesadas: peso de libros' }}</div></div></div>
                <div class="col-6 col-md-3"><div class="ali-kpi"><div class="kpi-tit">GMD</div>
                    <div class="kpi-val">{{ $peso['gmd_ultima'] !== null ? ($peso['gmd_ultima'] >= 0 ? '+' : '') . $n($peso['gmd_ultima'], 3) : '—' }}</div>
                    <div class="kpi-sub">{{ $peso['gmd_ultima'] !== null ? 'kg/día, último período' : 'Hacen falta dos pesadas' }}</div></div></div>
                <div class="col-6 col-md-3"><div class="ali-kpi"><div class="kpi-tit">ALIMENTACIÓN</div><div class="kpi-val">$ {{ $n($importeTotal) }}</div>
                    <div class="kpi-sub">{{ $n($kgTotal) }} kg en {{ $historial->count() }} {{ $historial->count() === 1 ? 'entrega' : 'entregas' }}</div></div></div>
            </div>
            @if ($sinPrecio > 0)
                <div class="ali-caja caja-alerta mt-3 small">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i>
                    {{ $sinPrecio === 1 ? 'Hay 1 entrega sin precio' : "Hay {$sinPrecio} entregas sin precio" }}: el costo de alimentación está incompleto.
                </div>
            @endif
        </div>
    </div>

    {{-- Historial de alimentación --}}
    <div class="card mat-card">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0"><i class="fa-solid fa-clock-rotate-left text-success me-2"></i> Entregas de alimento a la tropa</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Fecha</th><th>Alimento</th><th class="text-end">Cantidad</th><th class="text-end">Kg por cabeza</th><th class="text-end">Precio</th><th class="text-end">Importe</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($historial as $h)
                            <tr @class(['table-success' => $h->id === $a->id])>
                                <td class="text-nowrap">{{ $h->fecha->format('d/m/Y') }}</td>
                                <td>
                                    <span class="fw-semibold">{{ $h->alimento->nombre ?? '—' }}</span>
                                    <div class="small text-muted">{{ $h->alimento->tipo_label ?? '' }}{{ $h->id === $a->id ? ' · esta entrega' : '' }}</div>
                                </td>
                                <td class="text-end text-nowrap">
                                    {{ $h->cantidad_texto }}
                                    @if ($h->kilos !== null && $h->unidad !== 'kg') <div class="small text-muted">{{ $n($h->kilos) }} kg</div> @endif
                                </td>
                                <td class="text-end">{{ $h->kilos_por_cabeza !== null ? $n($h->kilos_por_cabeza, 1) : '—' }}</td>
                                <td class="text-end text-nowrap">{{ $h->precio_unitario !== null ? '$ ' . $n($h->precio_unitario, 2) . ' / ' . $h->unidad : '—' }}</td>
                                <td class="text-end text-nowrap">
                                    @if ($h->importe !== null) $ {{ $n($h->importe) }} @else <span class="badge bg-warning text-dark">Sin precio</span> @endif
                                </td>
                                <td class="text-end">
                                    @if ($h->id !== $a->id)
                                        <a href="{{ route('ganaderia.alimentacion.show', $h) }}" class="btn btn-sm btn-outline-secondary" title="Ver el detalle"><i class="fa-solid fa-eye"></i></a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    @if ($historial->count() > 1)
                        <tfoot>
                            <tr class="fw-semibold">
                                <td colspan="2">Total</td>
                                <td class="text-end text-nowrap">{{ $n($kgTotal) }} kg</td>
                                <td></td><td></td>
                                <td class="text-end text-nowrap">$ {{ $n($importeTotal) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
</div>

<style>
    .ali-wrap { max-width: 1100px; margin: 0 auto; }
    .ali-kpi { border: 1px solid #e3e9e5; border-radius: 14px; padding: 10px 14px; background: #fff; height: 100%; }
    .ali-kpi .kpi-tit { font-size: .75rem; color: #6c757d; letter-spacing: .03em; }
    .ali-kpi .kpi-val { font-size: 1.3rem; font-weight: 600; color: #0f5132; }
    .ali-kpi .kpi-sub { font-size: .8rem; color: #6c757d; }
    .ali-datos dt { font-weight: 600; color: #495057; }
    .ali-datos dd { margin-bottom: .45rem; }
    .ali-caja { border-radius: 12px; padding: 12px 14px; border: 1px solid; }
    .caja-alerta { background: #fff8e6; border-color: #f3d58a; color: #664d03; }
    .caja-neutra { background: #f8f9fa; border-color: #dee2e6; color: #495057; }
</style>
@endsection

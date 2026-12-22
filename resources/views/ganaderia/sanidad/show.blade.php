@extends('layouts.app')

@section('title', 'Tratamiento sanitario')

@php
    use App\Support\Ganaderia;
    use Carbon\Carbon;
    $n = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
    $hoy = Carbon::today();
    $diasA = fn ($fecha) => (int) $hoy->diffInDays($fecha, false);   // positivo = falta, negativo = pasó
    $propio = fn ($x) => $x->tropa_id === $tropa->id;
    // Carencia de este tratamiento
    $enCarencia = $t->carencia_hasta && $t->carencia_hasta->gte($hoy);
    // Datos de la aplicación que se muestran solo si tienen valor
    $datos = array_filter([
        'Vía' => $t->via_label,
        'Motivo o diagnóstico' => $t->motivo,
        'Responsable' => $t->responsable,
        'Veterinario' => $t->veterinario->name ?? null,
        'Lote del medicamento' => $t->lote_medicamento,
    ], fn ($v) => $v !== null && $v !== '');
@endphp

@section('content')
<div class="page-wrap trat-wrap">
    @include('ganaderia.abm._avisos')

    <div class="card mat-card mb-3">
        <div class="card-header header-mint py-3">
            <div class="mat-header">
                <h3 class="mat-title"><i class="fa-solid fa-syringe me-2"></i> {{ $t->descripcion }}</h3>
                <div class="ms-auto d-flex flex-wrap gap-2">
                    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('ganaderia.sanidad.index') }}" class="btn btn-outline-secondary btn-mat">Volver</a>
                    @include('ganaderia._imprimir')
                    <a href="{{ route('ganaderia.movimientos.create', ['tipo' => 'sanidad', 'tropa' => $tropa->id]) }}" class="btn btn-success btn-mat"><i class="fa-solid fa-plus me-1"></i> Cargar tratamiento</a>
                    @role('admin')
                        <a href="{{ route('ganaderia.tratamientos.edit', $t) }}" class="btn btn-primary btn-mat"><i class="fa-solid fa-pen me-1"></i> Editar</a>
                    @endrole
                </div>
            </div>
        </div>

        <div class="card-body">
            @include('ganaderia._registro_carga', ['registro' => $t])

            {{-- Lo principal del tratamiento --}}
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3"><div class="trat-kpi"><div class="kpi-tit">FECHA</div><div class="kpi-val">{{ $t->fecha->format('d/m/Y') }}</div><div class="kpi-sub">{{ $t->tipo_label }}</div></div></div>
                <div class="col-6 col-md-3"><div class="trat-kpi"><div class="kpi-tit">CABEZAS TRATADAS</div>
                    <div class="kpi-val">{{ $n($t->cabezas) }}</div>
                    <div class="kpi-sub">de {{ $n($t->cabezas_tropa) }} que tenía la tropa{{ $t->cabezas_tropa > 0 && $t->cabezas < $t->cabezas_tropa ? ' (' . $n($t->cabezas / $t->cabezas_tropa * 100) . ' %)' : '' }}</div></div></div>
                <div class="col-6 col-md-3"><div class="trat-kpi"><div class="kpi-tit">DOSIS</div>
                    <div class="kpi-val">{{ $t->dosis !== null ? $n($t->dosis, 2) . ' ' . $t->unidad : '—' }}</div>
                    <div class="kpi-sub">{{ $t->cantidad_total !== null ? 'Total ' . $n($t->cantidad_total, 2) . ' ' . $t->unidad : 'Por cabeza' }}</div></div></div>
                <div class="col-6 col-md-3"><div class="trat-kpi"><div class="kpi-tit">COSTO</div>
                    <div class="kpi-val">{{ $t->costo !== null ? '$ ' . $n($t->costo) : '—' }}</div>
                    <div class="kpi-sub">{{ $t->costo !== null && $t->cabezas > 0 ? '$ ' . $n($t->costo / $t->cabezas) . ' por cabeza' : 'Sin costo cargado' }}</div></div></div>
            </div>

            <div class="row g-3">
                {{-- Producto y aplicación --}}
                <div class="col-12 col-lg-6">
                    <h6 class="fw-bold mb-2"><i class="fa-solid fa-prescription-bottle-medical text-success me-1"></i> Producto y aplicación</h6>
                    <dl class="row trat-datos mb-0">
                        <dt class="col-5">Producto</dt>
                        <dd class="col-7">{{ $t->producto->nombre ?? '—' }}
                            @if ($t->producto?->principio_activo) <div class="small text-muted">{{ $t->producto->principio_activo }}</div> @endif
                        </dd>
                        @foreach ($datos as $etiqueta => $valor)
                            <dt class="col-5">{{ $etiqueta }}</dt><dd class="col-7">{{ $valor }}</dd>
                        @endforeach
                        @if ($t->vencimiento_medicamento)
                            <dt class="col-5">Vencimiento</dt>
                            <dd class="col-7">{{ $t->vencimiento_medicamento->format('d/m/Y') }}
                                @if ($t->vencimiento_medicamento->lt($t->fecha)) <span class="badge bg-danger">Estaba vencido al aplicarlo</span> @endif
                            </dd>
                        @endif
                        <dt class="col-5">Observación</dt>
                        <dd class="col-7" style="white-space: pre-line">{{ $t->observacion ?: '—' }}</dd>
                    </dl>
                </div>

                {{-- Carencia y próxima aplicación --}}
                <div class="col-12 col-lg-6">
                    <h6 class="fw-bold mb-2"><i class="fa-solid fa-hourglass-half text-success me-1"></i> Carencia</h6>
                    @if (! $t->carencia_hasta)
                        <div class="trat-caja caja-ok mb-3"><i class="fa-solid fa-circle-check me-1"></i> Sin carencia: este producto no impide faenar.</div>
                    @elseif ($enCarencia)
                        <div class="trat-caja caja-alerta mb-3">
                            <div class="fw-semibold"><i class="fa-solid fa-triangle-exclamation me-1"></i> En carencia hasta el {{ $t->carencia_hasta->format('d/m/Y') }}</div>
                            <div class="small">{{ $t->dias_carencia }} días de retiro. {{ $diasA($t->carencia_hasta) === 0 ? 'Termina hoy.' : 'Faltan ' . $diasA($t->carencia_hasta) . ' días.' }} No faenar ni vender a frigorífico antes.</div>
                        </div>
                    @else
                        <div class="trat-caja caja-ok mb-3"><i class="fa-solid fa-circle-check me-1"></i> Carencia cumplida el {{ $t->carencia_hasta->format('d/m/Y') }} ({{ $t->dias_carencia }} días).</div>
                    @endif

                    <h6 class="fw-bold mb-2"><i class="fa-solid fa-calendar-check text-success me-1"></i> Próxima aplicación</h6>
                    @if (! $t->proxima_fecha)
                        <div class="trat-caja caja-neutra">No tiene próxima aplicación.</div>
                    @else
                        @php
                            $d = $diasA($t->proxima_fecha);
                            $clase = match ($t->proxima_estado) { 'pendiente' => $d < 0 ? 'caja-peligro' : 'caja-alerta', 'cumplida' => 'caja-ok', default => 'caja-neutra' };
                        @endphp
                        <div class="trat-caja {{ $clase }}">
                            <div class="fw-semibold">{{ $t->proxima_fecha->format('d/m/Y') }}{{ $t->proxima_descripcion ? ' · ' . $t->proxima_descripcion : '' }}</div>
                            <div class="small">
                                @if ($t->proxima_estado === 'pendiente')
                                    Pendiente: {{ $d < 0 ? 'venció hace ' . abs($d) . ' días' : ($d === 0 ? 'es hoy' : 'faltan ' . $d . ' días') }}.
                                @elseif ($t->proxima_estado === 'cumplida')
                                    Hecha
                                    @if ($resueltaPor)
                                        con
                                        @if ($resueltaPor->tropa && auth()->user()->puedeVerEstablecimiento($resueltaPor->tropa->establecimiento_id))
                                            <a href="{{ route('ganaderia.tratamientos.show', $resueltaPor) }}">{{ $resueltaPor->descripcion }} del {{ $resueltaPor->fecha->format('d/m/Y') }}</a>
                                        @else
                                            {{ $resueltaPor->descripcion }} del {{ $resueltaPor->fecha->format('d/m/Y') }}
                                        @endif
                                    @endif.
                                @else
                                    Descartada: no se va a hacer.
                                @endif
                            </div>
                            @if ($t->proxima_estado === 'pendiente')
                                <div class="d-flex gap-2 mt-2">
                                    <a href="{{ route('ganaderia.movimientos.create', ['tipo' => 'sanidad', 'tropa' => $tropa->id]) }}" class="btn btn-sm btn-success">Cargar</a>
                                    <form action="{{ route('ganaderia.tratamientos.descartar', $t) }}" method="POST" onsubmit="return confirm('¿Descartar esta próxima aplicación? Deja de aparecer en las alertas.')">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-outline-secondary">Descartar</button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endif
                    @if ($resolvio->isNotEmpty())
                        <div class="small text-muted mt-2">
                            Este tratamiento dio por hecha la próxima aplicación de:
                            @foreach ($resolvio as $r)
                                @php $txt = $r->descripcion . ' del ' . $r->fecha->format('d/m/Y'); @endphp
                                @if ($r->tropa && auth()->user()->puedeVerEstablecimiento($r->tropa->establecimiento_id))
                                    <a href="{{ route('ganaderia.tratamientos.show', $r) }}">{{ $txt }}</a>{{ $loop->last ? '' : ',' }}
                                @else
                                    {{ $txt }}{{ $loop->last ? '' : ',' }}
                                @endif
                            @endforeach
                        </div>
                    @endif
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
                <div class="col-6 col-md-3"><div class="trat-kpi"><div class="kpi-tit">CABEZAS</div><div class="kpi-val">{{ $n($cabezas) }}</div>
                    <div class="kpi-sub">{{ $n($kilos) }} kg en total</div></div></div>
                <div class="col-6 col-md-3"><div class="trat-kpi"><div class="kpi-tit">ÚLTIMO PESO</div>
                    <div class="kpi-val">{{ $peso['ultimo_peso'] !== null ? $n($peso['ultimo_peso'], 1) . ' kg' : ($cabezas > 0 ? $n($kilos / $cabezas, 1) . ' kg' : '—') }}</div>
                    <div class="kpi-sub">{{ $peso['ultima_fecha'] ? 'Pesada del ' . Carbon::parse($peso['ultima_fecha'])->format('d/m/Y') : 'Sin pesadas: peso de libros' }}</div></div></div>
                <div class="col-6 col-md-3"><div class="trat-kpi"><div class="kpi-tit">GMD</div>
                    <div class="kpi-val">{{ $peso['gmd_ultima'] !== null ? ($peso['gmd_ultima'] >= 0 ? '+' : '') . $n($peso['gmd_ultima'], 3) : '—' }}</div>
                    <div class="kpi-sub">{{ $peso['gmd_ultima'] !== null ? 'kg/día, último período' : 'Hacen falta dos pesadas' }}</div></div></div>
                <div class="col-6 col-md-3"><div class="trat-kpi"><div class="kpi-tit">COSTO SANITARIO</div><div class="kpi-val">$ {{ $n($costoSanitario) }}</div>
                    <div class="kpi-sub">{{ $cabezas > 0 && $costoSanitario > 0 ? '$ ' . $n($costoSanitario / $cabezas) . ' por cabeza actual' : $historial->count() . ' tratamientos' }}</div></div></div>
            </div>

            <div class="row g-3 mt-1">
                <div class="col-12 col-md-6">
                    @if ($carencia)
                        <div class="trat-caja caja-alerta h-100">
                            <div class="fw-semibold"><i class="fa-solid fa-triangle-exclamation me-1"></i> La tropa está en carencia hasta el {{ $carencia->carencia_hasta->format('d/m/Y') }}</div>
                            <div class="small">Por {{ $carencia->descripcion }}, aplicado el {{ $carencia->fecha->format('d/m/Y') }}{{ $carencia->id === $t->id ? ' (este tratamiento)' : '' }}. No faenar ni vender a frigorífico antes.</div>
                        </div>
                    @else
                        <div class="trat-caja caja-ok h-100"><i class="fa-solid fa-circle-check me-1"></i> La tropa no está en carencia: se puede faenar.</div>
                    @endif
                </div>
                <div class="col-12 col-md-6">
                    <div class="trat-caja {{ $pendientes->isEmpty() ? 'caja-ok' : 'caja-neutra' }} h-100">
                        @if ($pendientes->isEmpty())
                            <i class="fa-solid fa-circle-check me-1"></i> No tiene próximas aplicaciones pendientes.
                        @else
                            <div class="fw-semibold mb-1"><i class="fa-solid fa-calendar-check me-1"></i> Próximas aplicaciones pendientes</div>
                            @foreach ($pendientes as $p)
                                @php $d = $diasA($p->proxima_fecha); @endphp
                                <div class="small">
                                    <span class="{{ $d < 0 ? 'text-danger fw-semibold' : '' }}">{{ $p->proxima_fecha->format('d/m/Y') }}</span>
                                    · {{ $p->proxima_descripcion ?: $p->descripcion }}
                                    <span class="text-muted">({{ $d < 0 ? 'venció hace ' . abs($d) . ' días' : ($d === 0 ? 'hoy' : 'en ' . $d . ' días') }})</span>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Historial sanitario --}}
    <div class="card mat-card">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0"><i class="fa-solid fa-clock-rotate-left text-success me-2"></i> Historial sanitario de la tropa</h5>
        </div>
        <div class="card-body">
            @if ($historial->contains(fn ($x) => ! $propio($x)))
                <p class="small text-muted">Incluye los tratamientos que recibió la tropa de la que salió, hasta el día en que se separó.</p>
            @endif
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Fecha</th><th>Tratamiento</th><th class="text-end">Cabezas</th><th>Carencia</th><th>Próxima</th><th class="text-end">Costo</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($historial as $h)
                            <tr @class(['table-success' => $h->id === $t->id])>
                                <td class="text-nowrap">{{ $h->fecha->format('d/m/Y') }}</td>
                                <td>
                                    <span class="fw-semibold">{{ $h->descripcion }}</span>
                                    <div class="small text-muted">{{ $h->tipo_label }}{{ ! $propio($h) ? ' · en la tropa ' . ($h->tropa->codigo ?? '') : '' }}{{ $h->id === $t->id ? ' · este tratamiento' : '' }}</div>
                                </td>
                                <td class="text-end">{{ $n($h->cabezas) }}</td>
                                <td class="text-nowrap">{{ $h->carencia_hasta ? 'hasta ' . $h->carencia_hasta->format('d/m/Y') : '—' }}</td>
                                <td class="text-nowrap">
                                    @if ($h->proxima_fecha)
                                        {{ $h->proxima_fecha->format('d/m/Y') }}
                                        @if ($h->proxima_estado === 'pendiente') <span class="badge bg-warning text-dark">Pendiente</span>
                                        @elseif ($h->proxima_estado === 'cumplida') <span class="badge bg-success">Hecha</span>
                                        @else <span class="badge bg-secondary">Descartada</span> @endif
                                    @else — @endif
                                </td>
                                <td class="text-end text-nowrap">{{ $h->costo !== null ? '$ ' . $n($h->costo) : '—' }}</td>
                                <td class="text-end">
                                    @if ($h->id !== $t->id && $h->tropa && auth()->user()->puedeVerEstablecimiento($h->tropa->establecimiento_id))
                                        <a href="{{ route('ganaderia.tratamientos.show', $h) }}" class="btn btn-sm btn-outline-secondary" title="Ver el detalle"><i class="fa-solid fa-eye"></i></a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
    .trat-wrap { max-width: 1100px; margin: 0 auto; }
    .trat-kpi { border: 1px solid #e3e9e5; border-radius: 14px; padding: 10px 14px; background: #fff; height: 100%; }
    .trat-kpi .kpi-tit { font-size: .75rem; color: #6c757d; letter-spacing: .03em; }
    .trat-kpi .kpi-val { font-size: 1.3rem; font-weight: 600; color: #0f5132; }
    .trat-kpi .kpi-sub { font-size: .8rem; color: #6c757d; }
    .trat-datos dt { font-weight: 600; color: #495057; }
    .trat-datos dd { margin-bottom: .45rem; }
    .trat-caja { border-radius: 12px; padding: 12px 14px; border: 1px solid; }
    .caja-ok { background: #edf8f0; border-color: #badcc4; color: #0f5132; }
    .caja-alerta { background: #fff8e6; border-color: #f3d58a; color: #664d03; }
    .caja-peligro { background: #fdf0f1; border-color: #f1b0b7; color: #842029; }
    .caja-neutra { background: #f8f9fa; border-color: #dee2e6; color: #495057; }
</style>
@endsection

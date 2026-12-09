@extends('layouts.app')

@section('title', 'Alertas sanitarias')

@php
    use App\Support\Ganaderia;
    $iconos = [
        'proxima' => 'fa-calendar-check', 'mortandad' => 'fa-skull', 'causa' => 'fa-repeat',
        'vencido' => 'fa-prescription-bottle-medical', 'carencia' => 'fa-syringe',
    ];
    $grupos = [
        'danger' => ['Requieren atención ya', 'Vencidas o graves.'],
        'warning' => ['Para revisar', 'Lo que vence en los próximos ' . Ganaderia::ALERTA_DIAS_ANTICIPACION . ' días y señales a mirar.'],
        'info' => ['Tropas en carencia', 'No se pueden faenar ni vender a frigorífico todavía.'],
    ];
@endphp

@section('content')
<div class="page-wrap carga-wrap">
    @include('ganaderia.abm._avisos')

    <div class="card mat-card">
        <div class="card-header header-mint py-3">
            <div class="mat-header">
                <h3 class="mat-title"><i class="fa-solid fa-bell me-2"></i> Alertas sanitarias</h3>
                <div class="ms-auto d-flex flex-wrap gap-2">
                    <a href="{{ route('ganaderia.sanidad.index') }}" class="btn btn-outline-secondary btn-mat"><i class="fa-solid fa-syringe me-1"></i> Sanidad</a>
                    <a href="{{ route('ganaderia.movimientos.create', ['tipo' => 'sanidad']) }}" class="btn btn-success btn-mat"><i class="fa-solid fa-plus me-1"></i> Cargar tratamiento</a>
                </div>
            </div>
        </div>

        <div class="card-body">
            <p class="text-muted small mb-3">
                Las alertas se calculan solas con lo que se fue cargando: próximas aplicaciones, mortandad fuera de lo normal,
                causas de muerte que se repiten, medicamentos vencidos y tropas en carencia.
                Una próxima aplicación desaparece cuando se carga otro tratamiento del mismo tipo y con el mismo producto, o si se descarta.
            </p>

            @if ($alertas->isEmpty())
                <div class="text-center py-5">
                    <i class="fa-solid fa-circle-check text-success fs-1 mb-2"></i>
                    <div class="fw-semibold">No hay alertas.</div>
                    <div class="text-muted small">Todo al día.</div>
                </div>
            @endif

            @foreach ($grupos as $nivel => [$titulo, $ayuda])
                @php $lista = $alertas->where('nivel', $nivel); @endphp
                @continue($lista->isEmpty())

                <h6 class="mt-3 mb-1 fw-bold text-{{ $nivel === 'info' ? 'secondary' : $nivel }}">{{ $titulo }} <span class="badge bg-{{ $nivel === 'info' ? 'secondary' : $nivel }} {{ $nivel === 'warning' ? 'text-dark' : '' }}">{{ $lista->count() }}</span></h6>
                <div class="small text-muted mb-2">{{ $ayuda }}</div>

                @foreach ($lista as $a)
                    <div class="alerta alerta-{{ $nivel }}">
                        <div class="icono"><i class="fa-solid {{ $iconos[$a['tipo']] ?? 'fa-bell' }}"></i></div>
                        <div class="flex-fill min-w-0">
                            <div class="fw-semibold">{{ $a['titulo'] }}</div>
                            <div class="small">{{ $a['detalle'] }}</div>
                            @if ($a['tropa'])
                                <div class="small text-muted">
                                    <a href="{{ route('ganaderia.tropas.show', $a['tropa']) }}" class="fw-semibold">{{ $a['tropa']->codigo }}</a>
                                    · {{ $a['tropa']->nombre ?: ($a['tropa']->categoria->nombre ?? '') }} · {{ $a['tropa']->deposito->nombre ?? '' }} ({{ $a['tropa']->establecimiento->nombre ?? '' }})
                                </div>
                            @endif
                        </div>
                        @if ($a['tipo'] === 'proxima' && $a['tropa'])
                            <div class="d-flex flex-column gap-1">
                                <a href="{{ route('ganaderia.movimientos.create', ['tipo' => 'sanidad', 'tropa' => $a['tropa']->id]) }}" class="btn btn-sm btn-success text-nowrap">Cargar</a>
                                <form action="{{ route('ganaderia.tratamientos.descartar', $a['tratamiento']) }}" method="POST"
                                      onsubmit="return confirm('¿Descartar esta próxima aplicación? Deja de aparecer en las alertas.')">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm btn-outline-secondary w-100">Descartar</button>
                                </form>
                            </div>
                        @endif
                    </div>
                @endforeach
            @endforeach

            <div class="form-text mt-3">
                Criterios: mortandad alta = {{ Ganaderia::ALERTA_MORTANDAD_MIN }} o más muertes y al menos {{ number_format(Ganaderia::ALERTA_MORTANDAD_PCT, 0) }} % de la tropa
                en {{ Ganaderia::ALERTA_MORTANDAD_DIAS }} días (en rojo desde el {{ number_format(Ganaderia::ALERTA_MORTANDAD_PCT * 2, 0) }} %).
                Causa repetida = la misma causa {{ Ganaderia::ALERTA_CAUSA_REPETIDA }} o más veces en un establecimiento en {{ Ganaderia::ALERTA_MORTANDAD_DIAS }} días.
            </div>
        </div>
    </div>
</div>

<style>
    .carga-wrap { max-width: 900px; margin: 0 auto; }
    .alerta { display: flex; gap: 12px; align-items: flex-start; border: 1px solid #e3e9e5; border-left-width: 5px; border-radius: 12px; padding: 10px 14px; margin-bottom: 8px; background: #fff; }
    .alerta .icono { flex: 0 0 34px; height: 34px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; }
    .alerta-danger { border-left-color: #dc3545; } .alerta-danger .icono { background: #dc3545; }
    .alerta-warning { border-left-color: #ffc107; } .alerta-warning .icono { background: #e0a800; }
    .alerta-info { border-left-color: #0d6efd; } .alerta-info .icono { background: #0d6efd; }
    .min-w-0 { min-width: 0; }
</style>
@endsection

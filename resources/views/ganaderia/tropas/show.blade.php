@extends('layouts.app')

@section('title', 'Tropa ' . $tropa->codigo)

@php
    use App\Support\Ganaderia;
    $n = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
    $signo = fn ($v) => ($v > 0 ? '+' : '') . number_format((float) $v, 0, ',', '.');
    $ultimoId = $movimientos->max('id');
@endphp

@section('content')
<div class="page-wrap">
    @include('ganaderia.abm._avisos')

    <div class="card mat-card mb-3">
        <div class="card-header header-mint py-3">
            <div class="mat-header">
                <h3 class="mat-title">
                    <i class="fa-solid fa-layer-group me-2"></i> Tropa {{ $tropa->codigo }}
                    @if ($tropa->nombre) <small class="text-muted fw-normal ms-1">· {{ $tropa->nombre }}</small> @endif
                    @if ($tropa->estado === 'cerrada') <span class="badge bg-secondary ms-2">Cerrada</span> @endif
                    @if ($carencia) <span class="badge bg-warning text-dark ms-2" title="No faenar antes de esa fecha"><i class="fa-solid fa-syringe me-1"></i>Carencia hasta {{ $carencia->carencia_hasta->format('d/m/Y') }}</span> @endif
                </h3>
                <div class="ms-auto d-flex flex-wrap gap-2">
                    <a href="{{ route('ganaderia.tropas.index') }}" class="btn btn-outline-secondary btn-mat">Volver</a>
                    @include('ganaderia._imprimir')
                    @if ($tropa->estado === 'activa')
                        <a href="{{ route('ganaderia.movimientos.create', ['tropa' => $tropa->id]) }}" class="btn btn-success btn-mat">
                            <i class="fa-solid fa-plus me-1"></i> Cargar movimiento
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <div class="card-body">
            {{-- Números de la tropa --}}
            <div class="row g-3 mb-3">
                <div class="col-6 col-lg-3">
                    <div class="tropa-kpi"><div class="k">Cabezas</div><div class="v">{{ $n($cabezas) }}</div></div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="tropa-kpi"><div class="k">Kilos</div><div class="v">{{ $n($kilos) }}</div></div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="tropa-kpi"><div class="k">Kg por cabeza</div><div class="v">{{ $cabezas > 0 ? $n($promedio, 1) : '—' }}</div></div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="tropa-kpi">
                        <div class="k">Mortandad</div>
                        <div class="v {{ $muertas > 0 ? 'text-danger' : '' }}">{{ $n($muertas) }}</div>
                        <div class="s">{{ $ingresadas > 0 ? $n($muertas * 100 / $ingresadas, 1) . ' % de ' . $n($ingresadas) . ' ingresadas' : '' }}</div>
                    </div>
                </div>
            </div>

            {{-- Datos --}}
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <div class="kv"><div class="k">Categoría</div><div class="v">{{ $tropa->categoria->nombre ?? '—' }}</div></div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="kv"><div class="k">Ubicación actual</div><div class="v">{{ $tropa->deposito->nombre ?? '—' }} · {{ $tropa->establecimiento->nombre ?? '' }}</div></div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="kv">
                        <div class="k">Tenencia</div>
                        <div class="v">{{ $tropa->tenencia_label }}{{ $tropa->propietario ? ' · ' . $tropa->propietario->name : '' }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="kv"><div class="k">Alta</div><div class="v">{{ $tropa->fecha_alta->format('d/m/Y') }} · {{ ucfirst($tropa->origen) }}</div></div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="kv"><div class="k">Creada por</div><div class="v">{{ $tropa->creador->name ?? '—' }}</div></div>
                </div>
                @if ($tropa->partida_finnegans)
                    <div class="col-12 col-md-4">
                        <div class="kv"><div class="k">Partida Finnegans</div><div class="v">{{ $tropa->partida_finnegans }}</div></div>
                    </div>
                @endif
            </div>

            {{-- Nombre y observación (lo único editable a mano) --}}
            <button type="button" class="btn btn-outline-secondary btn-sm mt-3 d-flex align-items-center gap-2"
                    data-bs-toggle="collapse" data-bs-target="#editarTropa" aria-expanded="false">
                <i class="fa-solid fa-pen"></i> Editar nombre y observación
            </button>
            <div class="collapse mt-2" id="editarTropa">
                <form action="{{ route('ganaderia.tropas.update', $tropa) }}" method="POST" class="p-3 border rounded-4 bg-light">
                    @csrf @method('PUT')
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">Nombre</label>
                            <input type="text" name="nombre" class="form-control" value="{{ old('nombre', $tropa->nombre) }}" maxlength="100" placeholder="Ej.: Novillos feedlot julio">
                            <div class="form-text">Opcional. Ayuda a reconocer la tropa además del código.</div>
                        </div>
                        <div class="col-12 col-md-8">
                            <label class="form-label fw-semibold">Observación</label>
                            <input type="text" name="observacion" class="form-control" value="{{ old('observacion', $tropa->observacion) }}" maxlength="2000">
                            <div class="form-text">Las cabezas y los kilos no se editan acá: cambian solo con movimientos.</div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end mt-3">
                        <button class="btn btn-success btn-sm">Guardar</button>
                    </div>
                </form>
            </div>
            @if ($tropa->observacion)
                <div class="text-muted small mt-2"><i class="fa-regular fa-note-sticky me-1"></i> {{ $tropa->observacion }}</div>
            @endif
        </div>
    </div>

    {{-- Peso y GMD (Etapa 2) --}}
    @include('ganaderia.tropas._peso')

    {{-- Sanidad (Etapa 3) --}}
    @include('ganaderia.tropas._sanidad')

    {{-- Alimentación y costos (Etapa 4) --}}
    @include('ganaderia.tropas._alimentacion')
    @include('ganaderia.tropas._costos')

    {{-- Historial --}}
    <div class="card mat-card">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0"><i class="fa-solid fa-clock-rotate-left text-success me-2"></i> Historial de la tropa</h5>
        </div>
        <div class="card-body">
            <div class="linea-tiempo">
                @foreach ($movimientos as $m)
                    @php [$icono, $color] = Ganaderia::TIPOS_ESTILO[$m->tipo] ?? ['fa-circle', 'secondary']; @endphp
                    <div class="evento">
                        <div class="punto bg-{{ $color }}"><i class="fa-solid {{ $icono }}"></i></div>
                        <div class="cuerpo">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <div>
                                    <span class="fw-bold">{{ $m->tipo_label }}</span>
                                    @if ($m->subtipo && $m->subtipo !== 'peso') <span class="text-muted">· {{ $m->subtipo_label }}</span> @endif
                                    <div class="small text-muted">
                                        {{ $m->fecha->format('d/m/Y') }} · {{ $m->deposito->nombre ?? '' }}
                                        @if ($m->deposito?->establecimiento) ({{ $m->deposito->establecimiento->nombre }}) @endif
                                        · {{ $m->categoria->nombre ?? '' }}
                                    </div>
                                </div>
                                <div class="text-end">
                                    @if ($m->cabezas != 0)
                                        <span class="badge fs-6 {{ $m->cabezas > 0 ? 'bg-success' : 'bg-danger' }}">{{ $signo($m->cabezas) }} cab.</span>
                                    @endif
                                    <div class="small text-muted">{{ $signo($m->kilos) }} kg</div>
                                </div>
                            </div>

                            <div class="small mt-1">
                                @if ($m->tropaRelacionada)
                                    <div><i class="fa-solid fa-link me-1"></i>
                                        {{ $m->cabezas > 0 ? 'Viene de la tropa' : 'Pasa a la tropa' }}
                                        @if (auth()->user()->puedeVerEstablecimiento($m->tropaRelacionada->establecimiento_id))
                                            <a href="{{ route('ganaderia.tropas.show', $m->tropaRelacionada) }}">{{ $m->tropaRelacionada->codigo }}</a>
                                        @else
                                            <strong>{{ $m->tropaRelacionada->codigo }}</strong> (en otro establecimiento)
                                        @endif
                                    </div>
                                @endif
                                @if ($m->pesada)
                                    <div><strong>{{ $m->pesada->tipo_label }}:</strong>
                                        {{ $n($m->pesada->cabezas_pesadas) }} cabezas, {{ $n($m->pesada->kilos_balanza) }} kg de balanza{{ $m->pesada->desbaste_pct > 0 ? ' (desbaste ' . $n($m->pesada->desbaste_pct, 1) . ' %)' : '' }}
                                        → <strong>{{ $n($m->pesada->peso_promedio, 1) }} kg por cabeza</strong>
                                    </div>
                                @endif
                                @if ($m->causaMortandad) <div><strong>Causa:</strong> {{ $m->causaMortandad->nombre }}</div> @endif
                                @if ($m->vendedor) <div><strong>Vendedor:</strong> {{ $m->vendedor->name }}</div> @endif
                                @if ($m->consignatario) <div><strong>Consignatario:</strong> {{ $m->consignatario->name }}</div> @endif
                                @if ($m->cliente) <div><strong>Cliente:</strong> {{ $m->cliente->name }}</div> @endif
                                @if ($m->destino) <div><strong>Destino:</strong> {{ $m->destino }}</div> @endif
                                @if ($m->transportista || $m->patente) <div><strong>Transporte:</strong> {{ trim(($m->transportista ?? '') . ' ' . ($m->patente ?? '')) }}</div> @endif
                                @if ($m->documento_numero) <div><strong>{{ $m->documento_tipo ?: 'Documento' }}:</strong> {{ $m->documento_numero }}</div> @endif
                                @if ($m->importe !== null)
                                    <div><strong>{{ $m->tipo === 'salida' ? 'Venta' : 'Compra' }}:</strong> $ {{ $n($m->importe) }}{{ $m->precio_kg !== null ? ' ($ ' . $n($m->precio_kg, 2) . ' por kg)' : '' }}</div>
                                @endif
                                @if ($m->observacion) <div class="text-muted">{{ $m->observacion }}</div> @endif
                            </div>

                            {{-- Completar o corregir el precio de la compra o de la venta (administrador) --}}
                            @php
                                $conPrecio = $m->tipo === 'apertura'
                                    || ($m->tipo === 'ingreso' && in_array($m->subtipo, Ganaderia::INGRESOS_CON_PRECIO, true))
                                    || ($m->tipo === 'salida' && in_array($m->subtipo, Ganaderia::SALIDAS_CON_PRECIO, true));
                            @endphp
                            @role('admin')
                                @if ($conPrecio)
                                    <div class="collapse mt-2" id="precio{{ $m->id }}">
                                        <form action="{{ route('ganaderia.movimientos.precio', $m) }}" method="POST" class="row g-2 align-items-end">
                                            @csrf @method('PATCH')
                                            <div class="col-5 col-md-4">
                                                <label class="form-label small mb-1">Precio por kg</label>
                                                <input type="number" name="precio_kg" class="form-control form-control-sm" value="{{ $m->precio_kg !== null ? (float) $m->precio_kg : '' }}" min="0" step="0.01">
                                            </div>
                                            <div class="col-7 col-md-4">
                                                <label class="form-label small mb-1">o importe total</label>
                                                <input type="number" name="importe" class="form-control form-control-sm" value="" min="0" step="0.01" placeholder="{{ $m->importe !== null ? $n($m->importe) : '' }}">
                                            </div>
                                            <div class="col-12 col-md-4">
                                                <button class="btn btn-sm btn-success w-100">Guardar precio</button>
                                            </div>
                                            <div class="col-12 form-text mt-0">Sobre {{ $n(abs($m->kilos)) }} kg. Si se escribe el importe, el precio por kg se calcula solo.</div>
                                        </form>
                                    </div>
                                @endif
                            @endrole

                            <div class="d-flex justify-content-between align-items-center mt-1">
                                <div class="small text-muted">
                                    Cargó {{ $m->user->name ?? '—' }} el {{ $m->created_at?->format('d/m/Y H:i') }}
                                    · {{ Ganaderia::ORIGENES_CARGA[$m->origen_carga] ?? $m->origen_carga }}
                                    @if ($m->editado_at) · <span class="text-primary">Corrigió {{ $m->editor->name ?? '—' }} el {{ $m->editado_at->format('d/m/Y') }}</span> @endif
                                    · <a href="{{ route('ganaderia.movimientos.show', $m) }}">Ver detalle</a>
                                </div>
                                @role('admin')
                                    <a href="{{ route('ganaderia.movimientos.edit', $m) }}" class="btn btn-sm btn-outline-primary ms-auto me-1" title="Editar o anular el movimiento"><i class="fa-solid fa-pen"></i></a>
                                    @if ($conPrecio)
                                        <button type="button" class="btn btn-sm {{ $m->importe === null ? 'btn-outline-warning' : 'btn-outline-secondary' }} me-1" data-bs-toggle="collapse" data-bs-target="#precio{{ $m->id }}"
                                                title="{{ $m->importe === null ? 'Cargar el precio' : 'Corregir el precio' }}">
                                            <i class="fa-solid fa-dollar-sign"></i>{{ $m->importe === null ? ' Cargar precio' : '' }}
                                        </button>
                                    @endif
                                    @if ($m->id === $ultimoId || ($m->grupo && $movimientos->where('grupo', $m->grupo)->max('id') === $ultimoId))
                                        <form action="{{ route('ganaderia.movimientos.destroy', $m) }}" method="POST"
                                              onsubmit="return confirm('¿Eliminar este movimiento? El stock vuelve a como estaba antes.')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" title="Eliminar el último movimiento"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    @endif
                                @endrole
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            @role('admin')
                <div class="form-text mt-2">Solo se puede eliminar el <strong>último</strong> movimiento de la tropa, para que el historial no quede inconsistente.</div>
            @endrole
        </div>
    </div>
</div>

<style>
    .tropa-kpi { border: 1px solid #e3e9e5; border-radius: 14px; padding: 12px 16px; background: #fff; height: 100%; }
    .tropa-kpi .k { font-size: .78rem; text-transform: uppercase; letter-spacing: .04em; color: #5f6b64; }
    .tropa-kpi .v { font-size: 1.7rem; font-weight: 800; color: #0b4d2c; line-height: 1.2; }
    .tropa-kpi .s { font-size: .8rem; color: #5f6b64; }
    .kv .k { font-size: .78rem; text-transform: uppercase; letter-spacing: .04em; color: #5f6b64; }
    .kv .v { font-weight: 600; }
    .linea-tiempo { position: relative; padding-left: 8px; }
    .linea-tiempo .evento { display: flex; gap: 14px; position: relative; padding-bottom: 18px; }
    .linea-tiempo .evento:not(:last-child)::before { content: ''; position: absolute; left: 17px; top: 36px; bottom: 0; width: 2px; background: #e3e9e5; }
    .linea-tiempo .punto { flex: 0 0 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; font-size: .85rem; }
    .linea-tiempo .cuerpo { flex: 1; border: 1px solid #e3e9e5; border-radius: 14px; padding: 10px 14px; background: #fff; min-width: 0; }
</style>
@endsection

{{--
    Sanidad de la tropa. Recibe: $tropa, $tratamientos (propios y heredados de la tropa de origen),
    $carencia (tratamiento que la mantiene en carencia, o null) y $costoSanitario.
--}}
@php
    $n = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
    $cabezasHoy = $tropa->cabezas();
@endphp

<div class="card mat-card mb-3">
    <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center gap-2">
        <h5 class="mb-0"><i class="fa-solid fa-syringe text-success me-2"></i> Sanidad</h5>
        @if ($tropa->estado === 'activa')
            <a href="{{ route('ganaderia.movimientos.create', ['tipo' => 'sanidad', 'tropa' => $tropa->id]) }}" class="btn btn-outline-success btn-sm ms-auto">
                <i class="fa-solid fa-plus me-1"></i> Cargar tratamiento
            </a>
        @endif
    </div>
    <div class="card-body">
        @if ($carencia)
            <div class="alert alert-warning d-flex gap-2 align-items-start">
                <i class="fa-solid fa-triangle-exclamation mt-1"></i>
                <div>
                    <strong>En carencia hasta el {{ $carencia->carencia_hasta->format('d/m/Y') }}.</strong>
                    No faenar ni vender a frigorífico antes de esa fecha.
                    <div class="small">{{ $carencia->descripcion }}, aplicado el {{ $carencia->fecha->format('d/m/Y') }}{{ $carencia->tropa_id !== $tropa->id ? ' en la tropa ' . $carencia->tropa->codigo . ', de la que salió esta' : '' }}.</div>
                </div>
            </div>
        @endif

        @if ($tratamientos->isEmpty())
            <div class="text-muted">Todavía no hay tratamientos cargados para esta tropa.</div>
        @else
            @if ($costoSanitario > 0)
                <div class="row g-3 mb-3">
                    <div class="col-6 col-lg-3">
                        <div class="tropa-kpi"><div class="k">Costo sanitario</div><div class="v">$ {{ $n($costoSanitario) }}</div></div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="tropa-kpi">
                            <div class="k">Por cabeza</div>
                            <div class="v">$ {{ $cabezasHoy > 0 ? $n($costoSanitario / $cabezasHoy) : '—' }}</div>
                            <div class="s">Sobre las {{ $n($cabezasHoy) }} cabezas actuales</div>
                        </div>
                    </div>
                </div>
            @endif

            <div class="table-responsive">
                <table class="table table-sm align-middle mb-1">
                    <thead class="table-light">
                        <tr>
                            <th>Fecha</th>
                            <th>Tratamiento</th>
                            <th class="text-end">Cabezas</th>
                            <th>Dosis</th>
                            <th>Carencia</th>
                            <th>Próxima</th>
                            <th class="text-end">Costo</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tratamientos as $t)
                            <tr>
                                <td class="text-nowrap">{{ $t->fecha->format('d/m/Y') }}</td>
                                <td>
                                    <span class="fw-semibold">{{ $t->descripcion }}</span>
                                    <div class="small text-muted">
                                        {{ $t->tipo_label }}{{ $t->via_label ? ' · ' . $t->via_label : '' }}{{ $t->motivo ? ' · ' . $t->motivo : '' }}
                                        @if ($t->tropa_id !== $tropa->id) · <span class="badge bg-light text-secondary border">en {{ $t->tropa->codigo }}</span> @endif
                                    </div>
                                    @if ($t->veterinario || $t->responsable)
                                        <div class="small text-muted">{{ collect([$t->responsable, $t->veterinario?->name ? 'Vet.: ' . $t->veterinario->name : null])->filter()->implode(' · ') }}</div>
                                    @endif
                                    @if ($t->observacion) <div class="small text-muted">{{ $t->observacion }}</div> @endif
                                    <div class="small text-muted">Cargó {{ $t->user->name ?? '—' }} el {{ $t->created_at?->format('d/m/Y H:i') }}</div>
                                    @if ($t->editado_at) <div class="small text-primary">Corrigió {{ $t->editor->name ?? '—' }} el {{ $t->editado_at->format('d/m/Y H:i') }}</div> @endif
                                </td>
                                <td class="text-end text-nowrap">{{ $n($t->cabezas) }} <span class="text-muted small">de {{ $n($t->cabezas_tropa) }}</span></td>
                                <td class="text-nowrap">
                                    @if ($t->dosis !== null) {{ $n($t->dosis, 2) }} {{ $t->unidad }} @endif
                                    @if ($t->cantidad_total !== null) <div class="small text-muted">Total {{ $n($t->cantidad_total, 2) }} {{ $t->unidad }}</div> @endif
                                </td>
                                <td class="text-nowrap">
                                    @if ($t->carencia_hasta)
                                        <span class="{{ $t->carencia_hasta->isFuture() || $t->carencia_hasta->isToday() ? 'text-warning-emphasis fw-semibold' : 'text-muted' }}">hasta {{ $t->carencia_hasta->format('d/m/Y') }}</span>
                                        <div class="small text-muted">{{ $t->dias_carencia }} días</div>
                                    @else — @endif
                                </td>
                                <td class="text-nowrap">
                                    @if ($t->proxima_fecha)
                                        {{ $t->proxima_fecha->format('d/m/Y') }}
                                        <div class="small">
                                            @if ($t->proxima_estado === 'pendiente')
                                                <span class="badge bg-warning text-dark">Pendiente</span>
                                            @elseif ($t->proxima_estado === 'cumplida')
                                                <span class="badge bg-success">Hecha</span>
                                            @else
                                                <span class="badge bg-secondary">Descartada</span>
                                            @endif
                                        </div>
                                        @if ($t->proxima_descripcion) <div class="small text-muted">{{ $t->proxima_descripcion }}</div> @endif
                                    @else — @endif
                                </td>
                                <td class="text-end text-nowrap">{{ $t->costo !== null ? '$ ' . $n($t->costo) : '—' }}</td>
                                <td class="text-end text-nowrap">
                                    @if ($t->tropa && auth()->user()->puedeVerEstablecimiento($t->tropa->establecimiento_id))
                                        <a href="{{ route('ganaderia.tratamientos.show', $t) }}" class="btn btn-sm btn-outline-secondary" title="Ver el detalle"><i class="fa-solid fa-eye"></i></a>
                                    @endif
                                    @if ($t->proxima_estado === 'pendiente' && $t->tropa_id === $tropa->id)
                                        <form action="{{ route('ganaderia.tratamientos.descartar', $t) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('¿Descartar la próxima aplicación? Deja de aparecer en las alertas.')">
                                            @csrf @method('PATCH')
                                            <button class="btn btn-sm btn-outline-secondary" title="Descartar la próxima aplicación"><i class="fa-solid fa-bell-slash"></i></button>
                                        </form>
                                    @endif
                                    @role('admin')
                                        @if ($t->tropa_id === $tropa->id)
                                            <a href="{{ route('ganaderia.tratamientos.edit', $t) }}" class="btn btn-sm btn-outline-primary" title="Corregir el tratamiento"><i class="fa-solid fa-pen"></i></a>
                                            <form action="{{ route('ganaderia.tratamientos.destroy', $t) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('¿Eliminar este tratamiento?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" title="Eliminar el tratamiento"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        @endif
                                    @endrole
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="form-text">
                La <strong>próxima aplicación</strong> queda <em>hecha</em> sola cuando se carga otro tratamiento del mismo tipo y con el mismo producto (un curativo no cumple una vacunación de rutina).
                Si la tropa salió de otra, también se muestran los tratamientos que recibió antes de separarse.
            </div>
        @endif
    </div>
</div>

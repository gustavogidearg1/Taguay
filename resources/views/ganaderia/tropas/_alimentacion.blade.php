{{--
    Alimentación de la tropa: las entregas de alimento. Recibe: $tropa, $alimentaciones.
--}}
@php
    $n = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
    $kilosAlimento = (float) $alimentaciones->sum('kilos');
    $importeAlimento = (float) $alimentaciones->sum('importe');
@endphp

<div class="card mat-card mb-3">
    <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center gap-2">
        <h5 class="mb-0"><i class="fa-solid fa-wheat-awn text-success me-2"></i> Alimentación</h5>
        @if ($tropa->estado === 'activa')
            <a href="{{ route('ganaderia.movimientos.create', ['tipo' => 'alimentacion', 'tropa' => $tropa->id]) }}" class="btn btn-outline-success btn-sm ms-auto">
                <i class="fa-solid fa-plus me-1"></i> Cargar alimentación
            </a>
        @endif
    </div>
    <div class="card-body">
        @if ($alimentaciones->isEmpty())
            <div class="text-muted">Todavía no hay entregas de alimento para esta tropa.</div>
        @else
            <div class="row g-3 mb-3">
                <div class="col-6 col-lg-3">
                    <div class="tropa-kpi"><div class="k">Alimento entregado</div><div class="v">{{ $n($kilosAlimento) }} kg</div><div class="s">{{ $alimentaciones->count() }} entregas</div></div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="tropa-kpi"><div class="k">Costo de alimentación</div><div class="v">$ {{ $n($importeAlimento) }}</div></div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-sm align-middle mb-1">
                    <thead class="table-light">
                        <tr>
                            <th>Fecha</th>
                            <th>Alimento</th>
                            <th class="text-end">Cantidad</th>
                            <th class="text-end">Kg por cabeza</th>
                            <th class="text-end">Precio</th>
                            <th class="text-end">Importe</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($alimentaciones as $a)
                            <tr>
                                <td class="text-nowrap">{{ $a->fecha->format('d/m/Y') }}</td>
                                <td>
                                    <span class="fw-semibold">{{ $a->alimento->nombre ?? '—' }}</span>
                                    @if ($a->observacion) <div class="small text-muted">{{ $a->observacion }}</div> @endif
                                    <div class="small text-muted">Cargó {{ $a->user->name ?? '—' }} el {{ $a->created_at?->format('d/m/Y H:i') }}</div>
                                    @if ($a->editado_at) <div class="small text-primary">Corrigió {{ $a->editor->name ?? '—' }} el {{ $a->editado_at->format('d/m/Y H:i') }}</div> @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    {{ $a->cantidad_texto }}
                                    @if ($a->kilos !== null && $a->unidad !== 'kg') <div class="small text-muted">{{ $n($a->kilos) }} kg</div> @endif
                                </td>
                                <td class="text-end text-nowrap">{{ $a->kilos_por_cabeza !== null ? $n($a->kilos_por_cabeza, 1) : '—' }} <span class="small text-muted">({{ $n($a->cabezas_tropa) }} cab.)</span></td>
                                <td class="text-end text-nowrap">{{ $a->precio_unitario !== null ? '$ ' . $n($a->precio_unitario, 2) . ' / ' . $a->unidad : '—' }}</td>
                                <td class="text-end text-nowrap">
                                    @if ($a->importe !== null) $ {{ $n($a->importe) }} @else <span class="badge bg-warning text-dark">Sin precio</span> @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('ganaderia.alimentacion.show', $a) }}" class="btn btn-sm btn-outline-secondary" title="Ver el detalle"><i class="fa-solid fa-eye"></i></a>
                                    @role('admin')
                                        <a href="{{ route('ganaderia.alimentacion.edit', $a) }}" class="btn btn-sm btn-outline-primary" title="Corregir la entrega"><i class="fa-solid fa-pen"></i></a>
                                        <form action="{{ route('ganaderia.alimentacion.destroy', $a) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('¿Eliminar esta entrega de alimento?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" title="Eliminar la entrega"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    @endrole
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

{{--
    Costos de la tropa (los calcula CostoService). Recibe: $tropa, $costos.
    "Actual" = lo que tiene la hacienda que queda; "vendido" = lo que salió con las ventas.
--}}
@php
    $n = fn ($v, $d = 0) => $v === null ? '—' : number_format((float) $v, $d, ',', '.');
    $i = $costos['indicadores'];
    $av = $costos['avisos'];
    $hayCostos = $costos['total']['compra'] + $costos['total']['sanidad'] + $costos['total']['alimentacion'] > 0;
    $rubros = \App\Support\Ganaderia::RUBROS_COSTO;
@endphp

<div class="card mat-card mb-3">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fa-solid fa-coins text-success me-2"></i> Costos y resultado</h5>
    </div>
    <div class="card-body">
        @if (! $hayCostos && empty($costos['ventas']))
            <div class="text-muted">Todavía no hay costos: se arman con el precio de compra, la sanidad y la alimentación.</div>
        @else
            <div class="row g-3 mb-3">
                <div class="col-6 col-lg-3">
                    <div class="tropa-kpi">
                        <div class="k">Costo de la hacienda actual</div>
                        <div class="v">$ {{ $n($i['costo_actual']) }}</div>
                        <div class="s">{{ $i['cabezas'] > 0 ? '$ ' . $n($i['costo_cabeza']) . ' por cabeza' : 'Sin cabezas' }}</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="tropa-kpi">
                        <div class="k">Costo por kg en pie</div>
                        <div class="v">{{ $i['costo_kg_en_pie'] !== null ? '$ ' . $n($i['costo_kg_en_pie'], 2) : '—' }}</div>
                        <div class="s">Costo actual ÷ {{ $n($i['kilos']) }} kg</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="tropa-kpi">
                        <div class="k">Costo por kg producido</div>
                        <div class="v">{{ $i['costo_kg_producido'] !== null ? '$ ' . $n($i['costo_kg_producido'], 2) : '—' }}</div>
                        <div class="s">{{ $i['kg_producidos'] > 0 ? '(Sanidad + alimentación) ÷ ' . $n($i['kg_producidos']) . ' kg ganados' : 'Hace falta al menos una pesada' }}</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="tropa-kpi">
                        <div class="k">Conversión alimenticia</div>
                        <div class="v">{{ $i['conversion'] !== null ? $n($i['conversion'], 1) . ' a 1' : '—' }}</div>
                        <div class="s">{{ $i['conversion'] !== null ? 'Kg de alimento por kg ganado' : 'Hace falta alimento en kg y una pesada' }}</div>
                    </div>
                </div>
            </div>

            {{-- Avisos de datos que faltan: sin ellos el costo queda corto --}}
            @if ($av['compra_sin_precio'] || $av['alimento_sin_precio'] || $av['venta_sin_precio'])
                <div class="alert alert-warning small py-2">
                    <i class="fa-solid fa-circle-info me-1"></i> El costo puede estar incompleto:
                    {{ collect([
                        $av['compra_sin_precio'] ? 'el ingreso no tiene precio de compra' : null,
                        $av['alimento_sin_precio'] ? $av['alimento_sin_precio'] . ' entrega(s) de alimento sin precio' : null,
                        $av['venta_sin_precio'] ? $av['venta_sin_precio'] . ' venta(s) sin precio' : null,
                    ])->filter()->implode(', ') }}.
                    @role('admin') Los precios de compra y venta se cargan desde el historial, con el botón <i class="fa-solid fa-dollar-sign"></i>. @endrole
                </div>
            @endif

            <div class="table-responsive">
                <table class="table table-sm align-middle mb-1">
                    <thead class="table-light">
                        <tr>
                            <th>Rubro</th>
                            <th class="text-end">En la hacienda actual</th>
                            <th class="text-end">Salió con las ventas</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rubros as $k => $label)
                            <tr>
                                <td>{{ $label }}</td>
                                <td class="text-end">$ {{ $n($costos['actual'][$k]) }}</td>
                                <td class="text-end">$ {{ $n($costos['vendido'][$k]) }}</td>
                                <td class="text-end fw-semibold">$ {{ $n($costos['total'][$k]) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold">
                            <td>Total</td>
                            <td class="text-end">$ {{ $n($i['costo_actual']) }}</td>
                            <td class="text-end">$ {{ $n($costos['vendido']['compra'] + $costos['vendido']['sanidad'] + $costos['vendido']['alimentacion']) }}</td>
                            <td class="text-end">$ {{ $n($costos['total']['compra'] + $costos['total']['sanidad'] + $costos['total']['alimentacion']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            @if (! empty($costos['ventas']))
                <h6 class="mt-4 mb-2">Ventas y resultado</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-1">
                        <thead class="table-light">
                            <tr>
                                <th>Fecha</th>
                                <th>Salida</th>
                                <th class="text-end">Cabezas</th>
                                <th class="text-end">Kilos</th>
                                <th class="text-end">Venta</th>
                                <th class="text-end">Costo de lo vendido</th>
                                <th class="text-end">Resultado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($costos['ventas'] as $v)
                                <tr>
                                    <td class="text-nowrap">{{ $v['movimiento']->fecha->format('d/m/Y') }}</td>
                                    <td>{{ $v['movimiento']->subtipo_label }}</td>
                                    <td class="text-end">{{ $n($v['cabezas']) }}</td>
                                    <td class="text-end">{{ $n($v['kilos']) }}</td>
                                    <td class="text-end">{{ $v['importe'] !== null ? '$ ' . $n($v['importe']) : '—' }}</td>
                                    <td class="text-end">$ {{ $n($v['costo']) }}</td>
                                    <td class="text-end fw-semibold {{ $v['resultado'] === null ? '' : ($v['resultado'] >= 0 ? 'text-success' : 'text-danger') }}">
                                        {{ $v['resultado'] !== null ? '$ ' . $n($v['resultado']) : '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        @if ($i['resultado'] !== null)
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="4">Resultado de las ventas</td>
                                    <td class="text-end">$ {{ $n($i['ventas_importe']) }}</td>
                                    <td class="text-end">$ {{ $n($i['ventas_costo']) }}</td>
                                    <td class="text-end {{ $i['resultado'] >= 0 ? 'text-success' : 'text-danger' }}">$ {{ $n($i['resultado']) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            @endif

            <div class="form-text">
                Cuando salen cabezas, se llevan su parte del costo (cabezas que salen ÷ cabezas que había). Los animales muertos no se llevan costo: lo absorben los que quedan.
                @if ($av['heredado_de']) Esta tropa salió de la <strong>{{ $av['heredado_de'] }}</strong> y trae la parte del costo que le correspondía. @endif
                No incluye gastos de estructura (personal, arrendamiento…).
            </div>
        @endif
    </div>
</div>

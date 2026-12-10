@extends('layouts.app')

@section('title', 'Cargar movimiento de hacienda')

@php
    $n = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
    $depositosPorEst = $depositosDestino->groupBy(fn ($d) => $d->establecimiento->nombre ?? '');
@endphp

@section('content')
<div class="page-wrap carga-wrap">
    <div class="card mat-card">
        <div class="card-header header-mint py-3">
            <div class="mat-header">
                <h3 class="mat-title"><i class="fa-solid fa-cow me-2"></i> Cargar movimiento</h3>
                <div class="ms-auto"><a href="{{ route('ganaderia.stock') }}" class="btn btn-outline-secondary btn-mat">Volver</a></div>
            </div>
        </div>

        <div class="card-body">
            @include('ganaderia.abm._avisos')

            <form id="form-movimiento" action="{{ route('ganaderia.movimientos.store') }}" method="POST" autocomplete="off">
                @csrf

                {{-- 1) Qué pasó --}}
                <label class="form-label fw-semibold">¿Qué querés registrar? <span class="text-danger">*</span></label>
                <div class="row g-2 mb-2">
                    @foreach ($tipos as $clave => $t)
                        <div class="col-6 col-md-4">
                            <input type="radio" class="btn-check" name="tipo" id="tipo_{{ $clave }}" value="{{ $clave }}" @checked($tipoInicial === $clave)>
                            <label class="btn btn-outline-success w-100 tipo-btn" for="tipo_{{ $clave }}" data-ayuda="{{ $t['ayuda'] }}">{{ $t['label'] }}</label>
                        </div>
                    @endforeach
                </div>
                <div class="alert alert-light border py-2 small" id="ayudaTipo"></div>

                <div class="row g-3">
                    {{-- Fecha --}}
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Fecha <span class="text-danger">*</span></label>
                        <input type="date" name="fecha" class="form-control form-control-lg" value="{{ old('fecha', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                        <div class="form-text">El día en que ocurrió, aunque lo cargues después.</div>
                    </div>

                    {{-- Tropa (todo menos ingreso) --}}
                    <div class="col-12 col-md-8" data-tipos="traslado alimentacion sanidad pesada mortandad salida cambio_categoria ajuste">
                        <label class="form-label fw-semibold">Tropa <span class="text-danger">*</span></label>
                        <select name="tropa_id" id="tropa_id" class="form-select form-select-lg">
                            <option value="">Seleccionar…</option>
                            @foreach ($tropas as $t)
                                <option value="{{ $t->id }}"
                                        data-cabezas="{{ (int) $t->cabezas_actuales }}"
                                        data-kilos="{{ (float) $t->kilos_actuales }}"
                                        data-deposito="{{ $t->deposito_id }}"
                                        data-categoria="{{ $t->categoria_id }}"
                                        data-detalle="{{ ($t->categoria->nombre ?? '') . ' · ' . ($t->deposito->nombre ?? '') . ' (' . ($t->establecimiento->nombre ?? '') . ')' }}"
                                        @selected((string) $tropaInicial === (string) $t->id)>
                                    {{ $t->codigo }} · {{ $t->nombre ?: ($t->categoria->nombre ?? '') }} · {{ $t->deposito->nombre ?? '' }} · {{ $n($t->cabezas_actuales) }} cab.
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">El grupo de animales sobre el que cargás el movimiento. Solo aparecen las tropas con hacienda.</div>
                        <div id="infoTropa" class="info-tropa mt-2" hidden></div>
                    </div>
                </div>

                {{-- ================= INGRESO ================= --}}
                <div data-tipos="ingreso" class="bloque">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">Origen <span class="text-danger">*</span></label>
                            <select name="subtipo" id="origenIngreso" class="form-select form-select-lg">
                                @foreach ($origenes as $k => $label)
                                    <option value="{{ $k }}" @selected(old('subtipo', 'compra') === $k)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">De dónde viene. En hotelería la hacienda es de un tercero.</div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">Categoría <span class="text-danger">*</span></label>
                            <select name="categoria_id" class="form-select form-select-lg">
                                <option value="">Seleccionar…</option>
                                @foreach ($categorias as $c)
                                    <option value="{{ $c->id }}" @selected((string) old('categoria_id') === (string) $c->id)>{{ $c->nombre }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Si falta una, el administrador la agrega en ABM → Ganadería.</div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">Nombre de la tropa</label>
                            <input type="text" name="nombre" class="form-control form-control-lg" value="{{ old('nombre') }}" maxlength="100" placeholder="Opcional">
                            <div class="form-text">El código (T-0001) se pone solo. El nombre ayuda a reconocerla.</div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">Establecimiento <span class="text-danger">*</span></label>
                            <select id="establecimientoIngreso" class="form-select form-select-lg">
                                <option value="">Seleccionar…</option>
                                @foreach ($establecimientos as $e)
                                    <option value="{{ $e->id }}">{{ $e->nombre }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Solo aparecen los que tienen depósitos ganaderos.</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">Depósito <span class="text-danger">*</span></label>
                            <select name="deposito_id" id="depositoIngreso" class="form-select form-select-lg">
                                <option value="">Elegí primero el establecimiento…</option>
                                @foreach ($depositos as $d)
                                    <option value="{{ $d->id }}" data-establecimiento="{{ $d->establecimiento_id }}" @selected((string) old('deposito_id') === (string) $d->id)>{{ $d->nombre }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">El potrero o corral donde queda la hacienda.</div>
                        </div>

                        <div class="col-6 col-md-4">
                            <label class="form-label fw-semibold">Cabezas <span class="text-danger">*</span></label>
                            <input type="number" name="cabezas" id="cabezasIngreso" class="form-control form-control-lg" value="{{ old('cabezas') }}" min="1" step="1" inputmode="numeric">
                            <div class="form-text">Cantidad de animales.</div>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label fw-semibold">Kilos totales</label>
                            <input type="number" name="kilos" id="kilosIngreso" class="form-control form-control-lg" value="{{ old('kilos') }}" min="0" step="0.01" inputmode="decimal">
                            <div class="form-text">Peso de toda la tropa, ya con el desbaste descontado.</div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">Kg por cabeza</label>
                            <input type="text" id="promedioIngreso" class="form-control form-control-lg" readonly tabindex="-1" placeholder="Se calcula solo">
                            <div class="form-text">Kilos ÷ cabezas.</div>
                        </div>

                        <div class="col-12 col-md-6" data-origen="hoteleria">
                            @include('ganaderia._buscar_organizacion', ['campo' => 'propietario_id', 'etiqueta' => 'Propietario de la hacienda', 'obligatorio' => true, 'ayuda' => 'El dueño de los animales que Taguay tiene en hotelería.'])
                        </div>
                        <div class="col-12 col-md-6" data-origen="compra">
                            @include('ganaderia._buscar_organizacion', ['campo' => 'vendedor_id', 'etiqueta' => 'Vendedor', 'ayuda' => 'Opcional. A quién se le compró.'])
                        </div>
                        {{-- Precio de compra: es el primer costo de la tropa --}}
                        <div class="col-12" data-origen="compra">
                            @include('ganaderia.movimientos._precio', ['id' => 'Ingreso', 'titulo' => 'Precio de compra', 'ayuda' => 'Opcional, pero sin él el costo de la tropa no incluye la compra. Si no lo sabés, el administrador lo completa después.'])
                        </div>
                    </div>
                </div>

                {{-- ================= TRASLADO ================= --}}
                <div data-tipos="traslado" class="bloque">
                    <div class="row g-3">
                        <div class="col-12 col-md-8">
                            <label class="form-label fw-semibold">Depósito de destino <span class="text-danger">*</span></label>
                            <select name="deposito_destino_id" class="form-select form-select-lg">
                                <option value="">Seleccionar…</option>
                                @foreach ($depositosPorEst as $est => $lista)
                                    <optgroup label="{{ $est }}">
                                        @foreach ($lista as $d)
                                            <option value="{{ $d->id }}" @selected((string) old('deposito_destino_id') === (string) $d->id)>{{ $d->nombre }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            <div class="form-text">A dónde va. Puede ser en el mismo establecimiento o en otro.</div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">Cabezas</label>
                            <input type="number" name="cabezas" class="form-control form-control-lg" value="{{ old('cabezas') }}" min="1" step="1" inputmode="numeric" placeholder="Toda la tropa">
                            <div class="form-text">Vacío = se mueve toda la tropa. Si ponés una parte, esos animales forman una tropa nueva.</div>
                        </div>
                    </div>
                </div>

                {{-- ================= ALIMENTACIÓN ================= --}}
                <div data-tipos="alimentacion" class="bloque">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">Alimento <span class="text-danger">*</span></label>
                            <select name="alimento_id" id="alimentoSel" class="form-select form-select-lg">
                                <option value="">Seleccionar…</option>
                                @foreach ($alimentos as $a)
                                    <option value="{{ $a->id }}" data-unidad="{{ $a->unidad }}" data-precio="{{ $a->precio !== null ? (float) $a->precio : '' }}"
                                            data-kg="{{ $a->factorKilos() ?? '' }}" @selected((string) old('alimento_id') === (string) $a->id)>
                                        {{ $a->nombre }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text">Si falta, el administrador lo agrega en ABM → Ganadería → Alimentos.</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">Cantidad entregada <span class="text-danger">*</span></label>
                            <div class="input-group input-group-lg">
                                <input type="number" name="cantidad" id="cantidadAlim" class="form-control" value="{{ old('cantidad') }}" min="0.01" step="0.01" inputmode="decimal">
                                <span class="input-group-text" id="unidadAlim">kg</span>
                            </div>
                            <div class="form-text">Lo que se le dio a toda la tropa en esta entrega.</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">Precio por <span id="unidadPrecioAlim">kg</span></label>
                            <div class="input-group input-group-lg">
                                <span class="input-group-text">$</span>
                                <input type="number" name="precio_unitario" id="precioAlim" class="form-control" value="{{ old('precio_unitario') }}" min="0" step="0.01" inputmode="decimal">
                            </div>
                            <div class="form-text" id="ayudaPrecioAlim">Vacío = el precio vigente del catálogo.</div>
                        </div>
                        <div class="col-12 col-md-6 d-flex align-items-end">
                            <div class="info-tropa w-100" id="resultadoAlim" hidden></div>
                        </div>
                    </div>
                </div>

                {{-- ================= SANIDAD ================= --}}
                <div data-tipos="sanidad" class="bloque">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">Tipo de intervención <span class="text-danger">*</span></label>
                            <select name="subtipo" id="tipoTratamiento" class="form-select form-select-lg">
                                <option value="">Seleccionar…</option>
                                @foreach ($tiposTratamiento as $k => $label)
                                    <option value="{{ $k }}" @selected(old('subtipo') === $k)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Qué se hizo.</div>
                        </div>
                        <div class="col-12 col-md-8">
                            <label class="form-label fw-semibold">Producto <span class="text-danger" id="productoObligatorio">*</span></label>
                            <select name="producto_sanitario_id" id="productoSanitario" class="form-select form-select-lg">
                                <option value="">Seleccionar…</option>
                                @foreach ($productosSanitarios as $p)
                                    <option value="{{ $p->id }}" data-unidad="{{ $p->unidad }}" data-dosis="{{ $p->dosis_sugerida !== null ? (float) $p->dosis_sugerida : '' }}"
                                            data-carencia="{{ $p->dias_carencia }}" @selected((string) old('producto_sanitario_id') === (string) $p->id)>
                                        {{ $p->nombre }}{{ $p->principio_activo ? ' · ' . $p->principio_activo : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text">Si falta, el administrador lo agrega en ABM → Ganadería → Productos sanitarios.</div>
                        </div>

                        <div class="col-6 col-md-3">
                            <label class="form-label fw-semibold">Cabezas tratadas</label>
                            <input type="number" name="cabezas" id="cabezasTratadas" class="form-control form-control-lg" value="{{ old('cabezas') }}" min="1" step="1" inputmode="numeric" placeholder="Toda la tropa">
                            <div class="form-text">Vacío = toda la tropa.</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label fw-semibold">Dosis por cabeza</label>
                            <div class="input-group input-group-lg">
                                <input type="number" name="dosis" id="dosisTratamiento" class="form-control" value="{{ old('dosis') }}" min="0" step="0.01" inputmode="decimal">
                                <input type="text" name="unidad" id="unidadTratamiento" class="form-control unidad-dosis" value="{{ old('unidad') }}" maxlength="20" placeholder="ml">
                            </div>
                            <div class="form-text" id="ayudaDosis">Cantidad y unidad.</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label fw-semibold">Cantidad total</label>
                            <input type="number" name="cantidad_total" id="totalTratamiento" class="form-control form-control-lg" value="{{ old('cantidad_total') }}" min="0" step="0.01" inputmode="decimal" placeholder="Se calcula sola">
                            <div class="form-text">Dosis × cabezas, si no la escribís.</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label fw-semibold">Vía</label>
                            <select name="via" class="form-select form-select-lg">
                                <option value="">—</option>
                                @foreach ($vias as $k => $label)
                                    <option value="{{ $k }}" @selected(old('via') === $k)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Cómo se aplicó.</div>
                        </div>

                        <div class="col-12 col-md-8" id="bloqueMotivo">
                            <label class="form-label fw-semibold">Motivo o diagnóstico <span class="text-danger" id="motivoObligatorio" hidden>*</span></label>
                            <input type="text" name="motivo" class="form-control form-control-lg" value="{{ old('motivo') }}" maxlength="200" placeholder="Ej.: neumonía, queratoconjuntivitis…">
                            <div class="form-text">Obligatorio en los tratamientos curativos.</div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">Días de carencia</label>
                            <input type="number" name="dias_carencia" id="diasCarencia" class="form-control form-control-lg" value="{{ old('dias_carencia') }}" min="0" max="999" step="1" inputmode="numeric">
                            <div class="form-text" id="ayudaCarencia">Se completa con los del producto. Días antes de poder faenar.</div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">Próxima aplicación</label>
                            <input type="date" name="proxima_fecha" class="form-control form-control-lg" value="{{ old('proxima_fecha') }}">
                            <div class="form-text">Opcional. Aparece en las alertas unos días antes.</div>
                        </div>
                        <div class="col-12 col-md-8">
                            <label class="form-label fw-semibold">¿Qué hay que hacer ese día?</label>
                            <input type="text" name="proxima_descripcion" class="form-control form-control-lg" value="{{ old('proxima_descripcion') }}" maxlength="150" placeholder="Ej.: segunda dosis de la vacuna">
                            <div class="form-text">Opcional. Si lo dejás vacío, se usa el nombre del producto.</div>
                        </div>
                    </div>

                    <button type="button" class="btn btn-outline-secondary btn-sm w-100 d-flex justify-content-between align-items-center mt-3"
                            data-bs-toggle="collapse" data-bs-target="#datosSanidad" aria-expanded="false">
                        <span><i class="fa-solid fa-user-doctor me-1"></i> Responsable, veterinario, medicamento y costo</span>
                        <i class="fa-solid fa-chevron-down"></i>
                    </button>
                    <div class="collapse mt-2" id="datosSanidad">
                        <div class="p-3 border rounded-4 bg-light">
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-semibold">Responsable de la aplicación</label>
                                    <input type="text" name="responsable" class="form-control form-control-lg" value="{{ old('responsable') }}" maxlength="100">
                                </div>
                                <div class="col-12 col-md-6">
                                    @include('ganaderia._buscar_organizacion', ['campo' => 'veterinario_id', 'etiqueta' => 'Veterinario', 'ayuda' => 'Opcional. Si intervino un veterinario.'])
                                </div>
                                <div class="col-6 col-md-4">
                                    <label class="form-label fw-semibold">Lote del medicamento</label>
                                    <input type="text" name="lote_medicamento" class="form-control form-control-lg" value="{{ old('lote_medicamento') }}" maxlength="60">
                                </div>
                                <div class="col-6 col-md-4">
                                    <label class="form-label fw-semibold">Vencimiento</label>
                                    <input type="date" name="vencimiento_medicamento" class="form-control form-control-lg" value="{{ old('vencimiento_medicamento') }}">
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label fw-semibold">Costo total ($)</label>
                                    <input type="number" name="costo" class="form-control form-control-lg" value="{{ old('costo') }}" min="0" step="0.01" inputmode="decimal">
                                    <div class="form-text">De todo el tratamiento. Sirve para el costo sanitario por tropa.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ================= PESADA ================= --}}
                <div data-tipos="pesada" class="bloque">
                    <div class="row g-3">
                        <div class="col-6 col-md-4">
                            <label class="form-label fw-semibold">Cabezas pesadas <span class="text-danger">*</span></label>
                            <input type="number" name="cabezas" id="cabezasPesada" class="form-control form-control-lg" value="{{ old('cabezas') }}" min="1" step="1" inputmode="numeric">
                            <div class="form-text">Cuántos animales pasaron por la balanza. Puede ser una muestra.</div>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label fw-semibold">Kilos de balanza <span class="text-danger">*</span></label>
                            <input type="number" name="kilos" id="kilosPesada" class="form-control form-control-lg" value="{{ old('kilos') }}" min="1" step="0.01" inputmode="decimal">
                            <div class="form-text">El total que sumaron esos animales.</div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">Desbaste (%)</label>
                            <input type="number" name="desbaste_pct" id="desbastePesada" class="form-control form-control-lg" value="{{ old('desbaste_pct') }}" min="0" max="20" step="0.1" inputmode="decimal" placeholder="Opcional">
                            <div class="form-text">Si corresponde descontarlo. Vacío = se toma el peso de balanza.</div>
                        </div>
                        <div class="col-12">
                            <div id="resultadoPesada" class="info-tropa" hidden></div>
                        </div>
                    </div>
                </div>

                {{-- ================= MORTANDAD ================= --}}
                <div data-tipos="mortandad" class="bloque">
                    <div class="row g-3">
                        <div class="col-6 col-md-4">
                            <label class="form-label fw-semibold">Cabezas muertas <span class="text-danger">*</span></label>
                            <input type="number" name="cabezas" class="form-control form-control-lg" value="{{ old('cabezas') }}" min="1" step="1" inputmode="numeric">
                            <div class="form-text">Se descuentan del stock.</div>
                        </div>
                        <div class="col-6 col-md-8">
                            <label class="form-label fw-semibold">Causa <span class="text-danger">*</span></label>
                            <select name="causa_mortandad_id" class="form-select form-select-lg">
                                <option value="">Seleccionar…</option>
                                @foreach ($causas as $c)
                                    <option value="{{ $c->id }}" @selected((string) old('causa_mortandad_id') === (string) $c->id)>{{ $c->nombre }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Elegí la más cercana. Los detalles van en la observación.</div>
                        </div>
                    </div>
                </div>

                {{-- ================= SALIDA ================= --}}
                <div data-tipos="salida" class="bloque">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">Tipo de salida <span class="text-danger">*</span></label>
                            <select name="subtipo" id="tipoSalida" class="form-select form-select-lg">
                                <option value="">Seleccionar…</option>
                                @foreach ($tiposSalida as $k => $label)
                                    <option value="{{ $k }}" @selected(old('subtipo') === $k)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Por qué sale la hacienda.</div>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label fw-semibold">Cabezas <span class="text-danger">*</span></label>
                            <input type="number" name="cabezas" id="cabezasSalida" class="form-control form-control-lg" value="{{ old('cabezas') }}" min="1" step="1" inputmode="numeric">
                            <div class="form-text">Cuántas salen.</div>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label fw-semibold">Kilos reales</label>
                            <input type="number" name="kilos" id="kilosSalida" class="form-control form-control-lg" value="{{ old('kilos') }}" min="1" step="0.01" inputmode="decimal" placeholder="Opcional">
                            <div class="form-text">Si se pesó al cargar. Si no, se usa el peso promedio de la tropa.</div>
                        </div>
                        {{-- Aviso de carencia: solo si la tropa está en carencia y la salida va a faena --}}
                        <div class="col-12" id="avisoCarencia" hidden>
                            <div class="alert alert-warning mb-0">
                                <div class="fw-semibold"><i class="fa-solid fa-triangle-exclamation me-1"></i> <span id="textoCarencia"></span></div>
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" name="confirma_carencia" value="1" id="confirmaCarencia" @checked(old('confirma_carencia'))>
                                    <label class="form-check-label" for="confirmaCarencia">Sé que está en carencia y la salida igual se hace.</label>
                                </div>
                                <div class="small mt-1">Queda registrado en la observación del movimiento.</div>
                            </div>
                        </div>
                        {{-- Precio de venta: solo en las ventas (frigorífico o consignatario) --}}
                        <div class="col-12" id="preciosSalida" hidden>
                            @include('ganaderia.movimientos._precio', ['id' => 'Salida', 'titulo' => 'Precio de venta', 'ayuda' => 'Opcional. Con el precio, el sistema calcula el resultado de la venta (venta − costo de lo vendido).'])
                        </div>
                        <div class="col-12 col-md-6">
                            @include('ganaderia._buscar_organizacion', ['campo' => 'cliente_id', 'etiqueta' => 'Cliente', 'ayuda' => 'Opcional. Frigorífico o comprador.'])
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">Destino</label>
                            <input type="text" name="destino" class="form-control form-control-lg" value="{{ old('destino') }}" maxlength="200">
                            <div class="form-text">Opcional. Localidad o planta.</div>
                        </div>
                    </div>
                </div>

                {{-- ================= CAMBIO DE CATEGORÍA ================= --}}
                <div data-tipos="cambio_categoria" class="bloque">
                    <div class="row g-3">
                        <div class="col-12 col-md-8">
                            <label class="form-label fw-semibold">Categoría nueva <span class="text-danger">*</span></label>
                            <select name="categoria_nueva_id" class="form-select form-select-lg">
                                <option value="">Seleccionar…</option>
                                @foreach ($categorias as $c)
                                    <option value="{{ $c->id }}" @selected((string) old('categoria_nueva_id') === (string) $c->id)>{{ $c->nombre }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Por ejemplo, de Ternero a Novillito.</div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">Cabezas</label>
                            <input type="number" name="cabezas" class="form-control form-control-lg" value="{{ old('cabezas') }}" min="1" step="1" inputmode="numeric" placeholder="Toda la tropa">
                            <div class="form-text">Vacío = cambia toda la tropa. Si es una parte, se forma una tropa nueva.</div>
                        </div>
                    </div>
                </div>

                {{-- ================= AJUSTE ================= --}}
                <div data-tipos="ajuste" class="bloque">
                    <div class="row g-3">
                        <div class="col-6 col-md-4">
                            <label class="form-label fw-semibold">Cabezas (+ o −)</label>
                            <input type="number" name="cabezas" class="form-control form-control-lg" value="{{ old('cabezas') }}" step="1" inputmode="numeric" placeholder="Ej.: -2">
                            <div class="form-text">Positivo suma, negativo resta. Dejalo vacío si solo corregís kilos.</div>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label fw-semibold">Kilos (+ o −)</label>
                            <input type="number" name="kilos" class="form-control form-control-lg" value="{{ old('kilos') }}" step="0.01" inputmode="decimal" placeholder="Ej.: 350">
                            <div class="form-text">Para corregir el peso de la tropa.</div>
                        </div>
                    </div>
                </div>

                {{-- Transporte y documento (ingreso y salida) --}}
                <div data-tipos="ingreso salida" class="bloque">
                    <button type="button" class="btn btn-outline-secondary btn-sm w-100 d-flex justify-content-between align-items-center"
                            data-bs-toggle="collapse" data-bs-target="#datosTransporte" aria-expanded="false">
                        <span><i class="fa-solid fa-truck me-1"></i> Consignatario, transporte y documento</span>
                        <i class="fa-solid fa-chevron-down"></i>
                    </button>
                    <div class="collapse mt-2" id="datosTransporte">
                        <div class="p-3 border rounded-4 bg-light">
                            <div class="row g-3">
                                <div class="col-12">
                                    @include('ganaderia._buscar_organizacion', ['campo' => 'consignatario_id', 'etiqueta' => 'Consignatario', 'ayuda' => 'Opcional. Quien intermedia la operación.'])
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-semibold">Transportista</label>
                                    <input type="text" name="transportista" class="form-control form-control-lg" value="{{ old('transportista') }}" maxlength="100">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-semibold">Patente</label>
                                    <input type="text" name="patente" class="form-control form-control-lg" value="{{ old('patente') }}" maxlength="50" style="text-transform: uppercase">
                                </div>
                                <div class="col-5 col-md-4">
                                    <label class="form-label fw-semibold">Documento</label>
                                    <select name="documento_tipo" class="form-select form-select-lg">
                                        <option value="">—</option>
                                        @foreach ($documentos as $doc)
                                            <option value="{{ $doc }}" @selected(old('documento_tipo') === $doc)>{{ $doc }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-7 col-md-8">
                                    <label class="form-label fw-semibold">Número</label>
                                    <input type="text" name="documento_numero" class="form-control form-control-lg" value="{{ old('documento_numero') }}" maxlength="60">
                                    <div class="form-text">Número de remito, DTE, guía o factura.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Observación (siempre) --}}
                <div class="bloque">
                    <label class="form-label fw-semibold" id="labelObservacion">Observación</label>
                    <textarea name="observacion" class="form-control" rows="2" maxlength="2000">{{ old('observacion') }}</textarea>
                    <div class="form-text" id="ayudaObservacion">Opcional. Cualquier dato que ayude a entender el movimiento.</div>
                </div>

                <button type="submit" class="btn btn-success btn-lg w-100 mt-3 btn-mat">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Guardar movimiento
                </button>
            </form>
        </div>
    </div>
</div>

<style>
    .carga-wrap { max-width: 900px; margin: 0 auto; }
    .tipo-btn { padding: 12px 6px; font-weight: 700; border-radius: 12px; }
    .bloque { margin-top: 18px; }
    [data-tipos][hidden], [data-origen][hidden] { display: none !important; }
    .unidad-dosis { max-width: 90px; }
    .precio-caja { border: 1px solid #dee2e6; border-radius: 12px; padding: 12px 14px; background: #fff; }
    .info-tropa { border: 1px solid #badcc4; background: #edf8f0; border-radius: 12px; padding: 10px 14px; font-size: .95rem; }
    .org-buscador .org-resultados { position: absolute; z-index: 20; left: 0; right: 0; top: 100%; max-height: 260px; overflow-y: auto; }
    .org-buscador .org-limpiar { position: absolute; right: 10px; top: 50%; transform: translateY(-50%); border: 0; background: transparent; color: #6c757d; }
    [data-bs-toggle="collapse"] .fa-chevron-down { transition: transform .2s ease; }
    [data-bs-toggle="collapse"][aria-expanded="true"] .fa-chevron-down { transform: rotate(180deg); }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('form-movimiento');
    const radios = form.querySelectorAll('input[name="tipo"]');
    const ayudaTipo = document.getElementById('ayudaTipo');
    const formato = (v, d = 0) => Number(v).toLocaleString('es-AR', { minimumFractionDigits: d, maximumFractionDigits: d });
    // Fecha en formato dd/mm/aaaa, igual que en el resto del sistema.
    const fechaAr = f => f.toLocaleDateString('es-AR', { day: '2-digit', month: '2-digit', year: 'numeric' });

    // ---------- Mostrar solo los campos del tipo elegido ----------
    // Los campos de los bloques ocultos se deshabilitan: así no se envían
    // (varios bloques usan el mismo nombre de campo, por ejemplo "cabezas").
    function aplicarTipo() {
        const tipo = form.querySelector('input[name="tipo"]:checked')?.value;
        form.querySelectorAll('[data-tipos]').forEach(function (bloque) {
            const visible = bloque.dataset.tipos.split(' ').includes(tipo);
            bloque.hidden = !visible;
            bloque.querySelectorAll('input, select, textarea').forEach(el => { el.disabled = !visible; });
        });

        const label = form.querySelector('label[for="tipo_' + tipo + '"]');
        ayudaTipo.textContent = label ? label.dataset.ayuda : '';

        const esAjuste = tipo === 'ajuste';
        document.getElementById('labelObservacion').innerHTML = esAjuste ? 'Motivo del ajuste <span class="text-danger">*</span>' : 'Observación';
        document.getElementById('ayudaObservacion').textContent = esAjuste
            ? 'Obligatorio. Explicá por qué se corrige: recuento, error de carga, etc.'
            : 'Opcional. Cualquier dato que ayude a entender el movimiento.';

        aplicarOrigen();
        mostrarTropa();
    }
    radios.forEach(r => r.addEventListener('change', aplicarTipo));

    // ---------- Ingreso: campos según el origen ----------
    const origen = document.getElementById('origenIngreso');
    function aplicarOrigen() {
        const tipo = form.querySelector('input[name="tipo"]:checked')?.value;
        form.querySelectorAll('[data-origen]').forEach(function (bloque) {
            const visible = tipo === 'ingreso' && bloque.dataset.origen === origen.value;
            bloque.hidden = !visible;
            bloque.querySelectorAll('input').forEach(el => { el.disabled = !visible; });
        });
    }
    origen.addEventListener('change', aplicarOrigen);

    // ---------- Ingreso: depósitos del establecimiento elegido ----------
    const selEst = document.getElementById('establecimientoIngreso');
    const selDep = document.getElementById('depositoIngreso');
    const opcionesDep = Array.from(selDep.querySelectorAll('option[data-establecimiento]'));

    function filtrarDepositos() {
        const actual = selDep.value;
        selDep.innerHTML = '';
        const vacio = document.createElement('option');
        vacio.value = '';
        vacio.textContent = selEst.value ? 'Seleccionar…' : 'Elegí primero el establecimiento…';
        selDep.appendChild(vacio);
        opcionesDep.filter(o => o.dataset.establecimiento === selEst.value).forEach(o => selDep.appendChild(o));
        selDep.value = opcionesDep.some(o => o.value === actual && o.dataset.establecimiento === selEst.value) ? actual : '';
        if (selDep.options.length === 2) selDep.selectedIndex = 1;   // un solo depósito: se elige solo
    }
    // Si se vuelve con un error de validación, se recupera el establecimiento del depósito elegido
    const depElegido = opcionesDep.find(o => o.selected);
    if (depElegido) selEst.value = depElegido.dataset.establecimiento;
    selEst.addEventListener('change', filtrarDepositos);
    filtrarDepositos();
    if (depElegido) selDep.value = depElegido.value;

    // ---------- Ingreso: kilos por cabeza ----------
    const cab = document.getElementById('cabezasIngreso');
    const kil = document.getElementById('kilosIngreso');
    const prom = document.getElementById('promedioIngreso');
    function calcularPromedio() {
        const c = parseFloat(cab.value), k = parseFloat(kil.value);
        prom.value = c > 0 && k > 0 ? formato(k / c, 1) + ' kg' : '';
    }
    cab.addEventListener('input', calcularPromedio);
    kil.addEventListener('input', calcularPromedio);
    calcularPromedio();

    // ---------- Datos de la tropa elegida ----------
    const selTropa = document.getElementById('tropa_id');
    const info = document.getElementById('infoTropa');
    function mostrarTropa() {
        const o = selTropa.selectedOptions[0];
        if (!o || !o.value || selTropa.disabled) { info.hidden = true; return; }
        const c = Number(o.dataset.cabezas), k = Number(o.dataset.kilos);
        info.innerHTML = '<strong>' + formato(c) + ' cabezas</strong> · ' + formato(k) + ' kg · '
            + (c > 0 ? formato(k / c, 1) + ' kg por cabeza' : '') + '<br><span class="text-muted">' + o.dataset.detalle + '</span>';
        info.hidden = false;
    }
    selTropa.addEventListener('change', mostrarTropa);

    // ---------- Pesada: promedio de la muestra y diferencia con lo que figura ----------
    const cabP = document.getElementById('cabezasPesada');
    const kilP = document.getElementById('kilosPesada');
    const desP = document.getElementById('desbastePesada');
    const resP = document.getElementById('resultadoPesada');
    function calcularPesada() {
        const c = parseFloat(cabP.value), k = parseFloat(kilP.value), d = parseFloat(desP.value) || 0;
        if (!(c > 0 && k > 0) || cabP.disabled) { resP.hidden = true; return; }

        const promedio = k * (1 - d / 100) / c;
        let texto = '<strong>' + formato(promedio, 1) + ' kg por cabeza</strong>' + (d > 0 ? ' (con ' + formato(d, 1) + ' % de desbaste)' : '');

        const o = selTropa.selectedOptions[0];
        if (o && o.value) {
            const cabTropa = Number(o.dataset.cabezas), kgTropa = Number(o.dataset.kilos);
            if (cabTropa > 0 && kgTropa > 0) {
                const dif = promedio - kgTropa / cabTropa;
                texto += '<br><span class="text-muted">La tropa figura con ' + formato(kgTropa / cabTropa, 1) + ' kg: '
                    + (dif >= 0 ? 'ganó ' : 'perdió ') + formato(Math.abs(dif), 1) + ' kg por cabeza. Ese promedio se aplica a las '
                    + formato(cabTropa) + ' cabezas de la tropa.</span>';
            }
            if (c > cabTropa) texto += '<br><span class="text-danger">La tropa tiene ' + formato(cabTropa) + ' cabezas: no pueden haberse pesado más.</span>';
        }
        resP.innerHTML = texto;
        resP.hidden = false;
    }
    [cabP, kilP, desP].forEach(el => el.addEventListener('input', calcularPesada));
    selTropa.addEventListener('change', calcularPesada);
    radios.forEach(r => r.addEventListener('change', calcularPesada));

    // ---------- Buscador de organizaciones ----------
    const urlBuscar = @json(route('ganaderia.organizaciones.buscar'));
    form.querySelectorAll('[data-org-buscador]').forEach(function (caja) {
        const texto = caja.querySelector('[data-org-texto]');
        const oculto = caja.querySelector('[data-org-id]');
        const lista = caja.querySelector('[data-org-resultados]');
        const limpiar = caja.querySelector('[data-org-limpiar]');
        let espera = null;

        const elegir = function (id, nombre) {
            oculto.value = id; texto.value = nombre; lista.hidden = true; limpiar.hidden = !id;
        };
        limpiar.hidden = !oculto.value;

        texto.addEventListener('input', function () {
            oculto.value = '';            // si cambia el texto, hay que volver a elegir de la lista
            limpiar.hidden = true;
            clearTimeout(espera);
            const q = texto.value.trim();
            if (q.length < 2) { lista.hidden = true; return; }

            espera = setTimeout(async function () {
                const r = await fetch(urlBuscar + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } });
                const datos = r.ok ? await r.json() : [];
                lista.innerHTML = '';
                if (!datos.length) {
                    lista.innerHTML = '<div class="list-group-item text-muted small">Sin resultados</div>';
                } else {
                    datos.forEach(function (o) {
                        const b = document.createElement('button');
                        b.type = 'button';
                        b.className = 'list-group-item list-group-item-action';
                        b.textContent = o.name;
                        b.addEventListener('click', () => elegir(o.id, o.name));
                        lista.appendChild(b);
                    });
                }
                lista.hidden = false;
            }, 250);
        });

        limpiar.addEventListener('click', () => { elegir('', ''); texto.focus(); });
        document.addEventListener('click', e => { if (!caja.contains(e.target)) lista.hidden = true; });
        // Texto escrito pero sin elegir de la lista: se limpia para no confundir
        texto.addEventListener('blur', () => setTimeout(() => { if (!oculto.value) texto.value = ''; }, 400));
    });

    // ---------- Sanidad: datos sugeridos por el producto ----------
    const selProd = document.getElementById('productoSanitario');
    const tipoTrat = document.getElementById('tipoTratamiento');
    const dosisT = document.getElementById('dosisTratamiento');
    const unidadT = document.getElementById('unidadTratamiento');
    const totalT = document.getElementById('totalTratamiento');
    const cabT = document.getElementById('cabezasTratadas');
    const diasCar = document.getElementById('diasCarencia');
    const ayudaCar = document.getElementById('ayudaCarencia');
    const fechaInput = form.querySelector('input[name="fecha"]');

    function aplicarProducto(cambio) {
        const o = selProd.selectedOptions[0];
        if (!o || !o.value) return;
        if (cambio || !unidadT.value) unidadT.value = o.dataset.unidad || '';
        if (cambio || !diasCar.value) diasCar.value = o.dataset.carencia || 0;
        dosisT.placeholder = o.dataset.dosis ? 'Sug.: ' + formato(o.dataset.dosis, 2) : '';
        calcularTratamiento();
    }
    function calcularTratamiento() {
        // Cantidad total sugerida y fecha hasta la que dura la carencia
        const o = selTropa.selectedOptions[0];
        const cab = parseFloat(cabT.value) || (o && o.value ? Number(o.dataset.cabezas) : 0);
        const dosis = parseFloat(dosisT.value);
        totalT.placeholder = dosis > 0 && cab > 0 ? formato(dosis * cab, 2) + ' ' + (unidadT.value || '') : 'Se calcula sola';

        const dias = parseInt(diasCar.value, 10);
        if (dias > 0 && fechaInput.value) {
            const f = new Date(fechaInput.value + 'T00:00:00');
            f.setDate(f.getDate() + dias);
            ayudaCar.innerHTML = '<span class="text-warning-emphasis fw-semibold">Carencia hasta el ' + fechaAr(f) + '.</span> No faenar antes.';
        } else {
            ayudaCar.textContent = 'Se completa con los del producto. Días antes de poder faenar.';
        }
    }
    function aplicarTipoTratamiento() {
        const t = tipoTrat.value;
        document.getElementById('motivoObligatorio').hidden = t !== 'curativo';
        document.getElementById('productoObligatorio').hidden = t === 'control' || t === 'otro';
    }
    selProd.addEventListener('change', () => aplicarProducto(true));
    tipoTrat.addEventListener('change', aplicarTipoTratamiento);
    [dosisT, unidadT, cabT, diasCar, fechaInput].forEach(el => el.addEventListener('input', calcularTratamiento));
    selTropa.addEventListener('change', calcularTratamiento);
    aplicarProducto(false);
    aplicarTipoTratamiento();

    // ---------- Salida: aviso de carencia ----------
    const carencias = @json($carencias);
    const salidasCarencia = @json($salidasConCarencia);
    const tipoSalida = document.getElementById('tipoSalida');
    function revisarCarencia() {
        const tipo = form.querySelector('input[name="tipo"]:checked')?.value;
        const hasta = carencias[selTropa.value];
        const aplica = tipo === 'salida' && hasta && salidasCarencia.includes(tipoSalida.value) && fechaInput.value <= hasta;
        const caja = document.getElementById('avisoCarencia');
        caja.hidden = !aplica;
        document.getElementById('confirmaCarencia').disabled = !aplica;
        if (aplica) {
            document.getElementById('textoCarencia').textContent = 'Esta tropa está en carencia hasta el '
                + fechaAr(new Date(hasta + 'T00:00:00')) + ': todavía no debería ir a faena.';
        }
    }
    [tipoSalida, selTropa].forEach(el => el.addEventListener('change', revisarCarencia));
    fechaInput.addEventListener('input', revisarCarencia);
    radios.forEach(r => r.addEventListener('change', revisarCarencia));

    // ---------- Alimentación: unidad, precio vigente y cuánto es por cabeza ----------
    const selAlim = document.getElementById('alimentoSel');
    const cantAlim = document.getElementById('cantidadAlim');
    const precioAlim = document.getElementById('precioAlim');
    const resAlim = document.getElementById('resultadoAlim');
    function calcularAlimento() {
        const a = selAlim.selectedOptions[0];
        const unidad = a && a.value ? a.dataset.unidad : 'kg';
        document.getElementById('unidadAlim').textContent = unidad;
        document.getElementById('unidadPrecioAlim').textContent = unidad;
        const vigente = a && a.value && a.dataset.precio !== '' ? Number(a.dataset.precio) : null;
        precioAlim.placeholder = vigente !== null ? formato(vigente, 2) : '';
        document.getElementById('ayudaPrecioAlim').textContent = !a || !a.value
            ? 'Vacío = el precio vigente del catálogo.'
            : (vigente !== null ? 'Vacío = $ ' + formato(vigente, 2) + ', el precio vigente del catálogo.' : 'Este alimento no tiene precio en el catálogo: escribilo o queda sin costo.');

        const cant = parseFloat(cantAlim.value);
        if (!(cant > 0) || !a || !a.value || cantAlim.disabled) { resAlim.hidden = true; return; }

        const precio = precioAlim.value !== '' ? parseFloat(precioAlim.value) : vigente;
        const o = selTropa.selectedOptions[0];
        const cabezas = o && o.value ? Number(o.dataset.cabezas) : 0;
        const kilos = a.dataset.kg !== '' ? cant * Number(a.dataset.kg) : null;
        let texto = kilos !== null ? '<strong>' + formato(kilos) + ' kg</strong>' + (cabezas > 0 ? ' · ' + formato(kilos / cabezas, 1) + ' kg por cabeza' : '') : '<strong>' + formato(cant, 2) + ' ' + unidad + '</strong>';
        if (precio !== null) {
            texto += '<br><span class="text-success fw-semibold">$ ' + formato(precio * cant) + '</span>'
                + (cabezas > 0 ? ' <span class="text-muted">($ ' + formato(precio * cant / cabezas) + ' por cabeza)</span>' : '');
        } else {
            texto += '<br><span class="text-warning-emphasis">Sin precio: no suma al costo.</span>';
        }
        resAlim.innerHTML = texto;
        resAlim.hidden = false;
    }
    [cantAlim, precioAlim].forEach(el => el.addEventListener('input', calcularAlimento));
    selAlim.addEventListener('change', calcularAlimento);
    selTropa.addEventListener('change', calcularAlimento);
    radios.forEach(r => r.addEventListener('change', calcularAlimento));

    // ---------- Precio de compra o de venta: precio por kg ↔ importe total ----------
    // Se escribe uno de los dos; el otro se muestra calculado (si se escriben los dos, manda el importe).
    function kilosDe(id) {
        if (id === 'Ingreso') return parseFloat(document.getElementById('kilosIngreso').value) || 0;
        const reales = parseFloat(document.getElementById('kilosSalida').value);
        if (reales > 0) return reales;
        const o = selTropa.selectedOptions[0];
        const cab = parseFloat(document.getElementById('cabezasSalida').value);
        return o && o.value && cab > 0 && Number(o.dataset.cabezas) > 0 ? cab * Number(o.dataset.kilos) / Number(o.dataset.cabezas) : 0;
    }
    const ayudasPrecio = {};
    function calcularPrecio(id) {
        const pk = document.getElementById('precioKg' + id), imp = document.getElementById('importe' + id);
        const res = document.getElementById('resultadoPrecio' + id);
        ayudasPrecio[id] ??= res.textContent;
        const kilos = kilosDe(id), p = parseFloat(pk.value), i = parseFloat(imp.value);
        pk.placeholder = ''; imp.placeholder = '';
        if (i > 0 && kilos > 0) {
            pk.placeholder = formato(i / kilos, 2);
            res.innerHTML = '<strong>$ ' + formato(i / kilos, 2) + ' por kg</strong> sobre ' + formato(kilos) + ' kg.';
        } else if (p > 0 && kilos > 0) {
            imp.placeholder = formato(p * kilos);
            res.innerHTML = '<strong>Importe: $ ' + formato(p * kilos) + '</strong> (' + formato(kilos) + ' kg × $ ' + formato(p, 2) + ').';
        } else {
            res.textContent = ayudasPrecio[id];
        }
    }
    ['Ingreso', 'Salida'].forEach(function (id) {
        ['precioKg' + id, 'importe' + id].forEach(el => document.getElementById(el).addEventListener('input', () => calcularPrecio(id)));
    });
    ['kilosIngreso', 'kilosSalida', 'cabezasSalida'].forEach(el => document.getElementById(el).addEventListener('input', () => { calcularPrecio('Ingreso'); calcularPrecio('Salida'); }));
    selTropa.addEventListener('change', () => calcularPrecio('Salida'));

    // El precio de venta solo se pide en las ventas (no en devoluciones ni consumo propio)
    const salidasPrecio = @json($salidasConPrecio);
    function aplicarPrecioSalida() {
        const tipo = form.querySelector('input[name="tipo"]:checked')?.value;
        const visible = tipo === 'salida' && salidasPrecio.includes(tipoSalida.value);
        const caja = document.getElementById('preciosSalida');
        caja.hidden = !visible;
        caja.querySelectorAll('input').forEach(el => { el.disabled = !visible; });
    }
    tipoSalida.addEventListener('change', aplicarPrecioSalida);
    radios.forEach(r => r.addEventListener('change', aplicarPrecioSalida));

    aplicarTipo();
    calcularPesada();
    revisarCarencia();
    calcularAlimento();
    aplicarPrecioSalida();
    calcularPrecio('Ingreso');
    calcularPrecio('Salida');
});
</script>
@endsection

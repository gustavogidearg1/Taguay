<?php

namespace App\Http\Controllers\Ganaderia;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Ganaderia\Concerns\LimitaPorEstablecimiento;
use App\Mail\IngresoHaciendaMail;
use App\Models\Alimento;
use App\Models\Categoria;
use App\Models\CausaMortandad;
use App\Models\Deposito;
use App\Models\HaciendaMovimiento;
use App\Models\Organizacion;
use App\Models\ProductoSanitario;
use App\Models\Tropa;
use App\Services\Ganaderia\AlimentacionService;
use App\Services\Ganaderia\HaciendaService;
use App\Services\Ganaderia\SanidadService;
use App\Support\Ganaderia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

/**
 * Movimientos de hacienda: la carga (ingreso, traslado, alimentación, sanidad, pesada, mortandad, salida, cambio de categoría, ajuste)
 * y el listado. Las reglas de stock están en App\Services\Ganaderia\HaciendaService.
 */
class MovimientoController extends Controller
{
    use LimitaPorEstablecimiento;

    public function __construct(private HaciendaService $hacienda, private SanidadService $sanidad, private AlimentacionService $alimentacion)
    {
    }

    public function index(Request $request)
    {
        $tipo = array_key_exists((string) $request->input('tipo'), Ganaderia::TIPOS) ? $request->input('tipo') : null;

        $movimientos = $this->limitar(HaciendaMovimiento::with(['tropa', 'categoria', 'establecimiento', 'deposito', 'causaMortandad', 'cliente', 'vendedor', 'user', 'pesada']))
            ->when($tipo, fn ($q) => $q->where('tipo', $tipo))
            ->when($request->input('establecimiento_id'), fn ($q, $v) => $q->where('establecimiento_id', $v))
            ->when($request->input('desde'), fn ($q, $v) => $q->whereDate('fecha', '>=', $v))
            ->when($request->input('hasta'), fn ($q, $v) => $q->whereDate('fecha', '<=', $v))
            ->orderByDesc('fecha')->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return view('ganaderia.movimientos.index', [
            'movimientos' => $movimientos,
            'tipo' => $tipo,
            'tipos' => Ganaderia::TIPOS,
            'establecimientos' => $this->establecimientosVisibles()->get(),
        ]);
    }

    public function create(Request $request)
    {
        // Tropas activas con su stock, para mostrar "cuánto hay" al elegirlas
        $saldos = DB::table('hacienda_movimientos')->selectRaw('tropa_id, SUM(cabezas) as cabezas, SUM(kilos) as kilos')->groupBy('tropa_id');

        $tropas = $this->limitar(Tropa::with(['categoria', 'establecimiento', 'deposito']), 'tropas.establecimiento_id')
            ->leftJoinSub($saldos, 's', 's.tropa_id', '=', 'tropas.id')
            ->select('tropas.*', DB::raw('COALESCE(s.cabezas, 0) as cabezas_actuales'), DB::raw('COALESCE(s.kilos, 0) as kilos_actuales'))
            ->where('tropas.estado', 'activa')
            ->orderBy('tropas.codigo')
            ->get();

        // Tropas en carencia hoy: para avisar al cargar una venta a frigorífico
        $carencias = $tropas->mapWithKeys(fn ($t) => [$t->id => $this->sanidad->carenciaVigente($t)?->carencia_hasta?->toDateString()])->filter();

        $tipoInicial = array_key_exists((string) $request->input('tipo'), Ganaderia::TIPOS_CARGA) ? $request->input('tipo') : 'ingreso';
        if ($request->filled('tropa') && $tipoInicial === 'ingreso') {
            $tipoInicial = 'traslado';   // si viene desde la ficha de una tropa, no es un ingreso
        }

        return view('ganaderia.movimientos.create', [
            'tipos' => Ganaderia::TIPOS_CARGA,
            'tipoInicial' => old('tipo', $tipoInicial),
            'tropaInicial' => old('tropa_id', $request->input('tropa')),
            'tropas' => $tropas,
            'categorias' => Categoria::activas()->get(),
            'establecimientos' => $this->establecimientosVisibles()->whereHas('depositos', fn ($q) => $q->where('activo', true))->get(),
            // El ingreso, solo en los campos del usuario; un traslado puede ir a cualquiera
            'depositos' => $this->limitar(Deposito::with('establecimiento'))->where('activo', true)->orderBy('nombre')->get(),
            'depositosDestino' => Deposito::with('establecimiento')->where('activo', true)->orderBy('nombre')->get(),
            'causas' => CausaMortandad::where('activo', true)->orderBy('orden')->orderBy('nombre')->get(),
            'origenes' => Ganaderia::ORIGENES_INGRESO,
            'tiposSalida' => Ganaderia::TIPOS_SALIDA,
            'documentos' => Ganaderia::DOCUMENTOS,
            'carencias' => $carencias,
            'productosSanitarios' => ProductoSanitario::where('activo', true)->orderBy('nombre')->get(),
            'tiposTratamiento' => Ganaderia::TIPOS_TRATAMIENTO,
            'vias' => Ganaderia::VIAS_APLICACION,
            'salidasConCarencia' => Ganaderia::SALIDAS_CON_CARENCIA,
            'alimentos' => Alimento::where('activo', true)->orderBy('nombre')->get(),
            'ingresosConPrecio' => Ganaderia::INGRESOS_CON_PRECIO,
            'salidasConPrecio' => Ganaderia::SALIDAS_CON_PRECIO,
        ]);
    }

    public function store(Request $request)
    {
        $tipo = $request->input('tipo');
        $userId = $request->user()->id;
        $origen = $request->user()->hasRole('admin') ? 'administracion' : 'campo';

        $request->validate([
            'tipo' => ['required', Rule::in(array_keys(Ganaderia::TIPOS_CARGA))],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
        ], [
            'fecha.before_or_equal' => 'La fecha no puede ser posterior a hoy.',
        ]);

        $comunes = [
            'transportista' => ['nullable', 'string', 'max:100'],
            'patente' => ['nullable', 'string', 'max:50'],
            'documento_tipo' => ['nullable', Rule::in(Ganaderia::DOCUMENTOS)],
            'documento_numero' => ['nullable', 'string', 'max:60'],
            'observacion' => ['nullable', 'string', 'max:2000'],
        ];
        // Precio de la compra o de la venta: por kilo o el importe total (uno de los dos alcanza)
        $precios = [
            'precio_kg' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'importe' => ['nullable', 'numeric', 'min:0', 'max:99999999999'],
        ];
        // Solo tropas y depósitos de los establecimientos del usuario (null = todos)
        $alcance = $this->alcance();
        $propios = fn ($regla) => $alcance === null ? $regla : $regla->where(fn ($q) => $q->whereIn('establecimiento_id', $alcance));
        $reglaTropa = ['required', $propios(Rule::exists('tropas', 'id')->where('estado', 'activa'))];
        $mensajes = [
            'tropa_id.required' => 'Elegí la tropa.',
            'tropa_id.exists' => 'La tropa no está activa o está en un establecimiento que no tenés asignado.',
            'cabezas.required' => 'Indicá la cantidad de cabezas.',
            'deposito_id.required' => 'Elegí el depósito.',
            'deposito_id.exists' => 'El depósito no está activo o es de un establecimiento que no tenés asignado.',
            'categoria_id.required' => 'Elegí la categoría.',
            'propietario_id.required_if' => 'En hotelería hay que indicar de quién es la hacienda.',
            'observacion.required' => 'En un ajuste hay que explicar el motivo.',
        ];

        switch ($tipo) {
            case 'ingreso':
                $d = $request->validate($comunes + $precios + [
                    'subtipo' => ['required', Rule::in(array_keys(Ganaderia::ORIGENES_INGRESO))],
                    'categoria_id' => ['required', 'exists:categorias,id'],
                    'deposito_id' => ['required', $propios(Rule::exists('depositos', 'id')->where('activo', true))],
                    'cabezas' => ['required', 'integer', 'min:1', 'max:1000000'],
                    'kilos' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
                    'nombre' => ['nullable', 'string', 'max:100'],
                    'propietario_id' => ['nullable', 'required_if:subtipo,hoteleria', 'exists:organizaciones,id'],
                    'vendedor_id' => ['nullable', 'exists:organizaciones,id'],
                    'consignatario_id' => ['nullable', 'exists:organizaciones,id'],
                ], $mensajes);

                $d['fecha'] = $request->input('fecha');
                $d['tenencia'] = $d['subtipo'] === 'hoteleria' ? 'terceros' : 'propia';
                if (! in_array($d['subtipo'], Ganaderia::INGRESOS_CON_PRECIO, true)) {
                    unset($d['precio_kg'], $d['importe']);   // hotelería y nacimiento no tienen precio de compra
                }
                $d['origen_carga'] = $origen;

                $tropa = $this->hacienda->ingreso($d, $userId);
                $this->avisarIngreso($tropa, $request);

                return redirect()->route('ganaderia.tropas.show', $tropa)
                    ->with('success', "Ingreso registrado: se creó la tropa {$tropa->codigo} con {$d['cabezas']} cabezas.");

            case 'traslado':
                $d = $request->validate([
                    'tropa_id' => $reglaTropa,
                    'deposito_destino_id' => ['required', Rule::exists('depositos', 'id')->where('activo', true)],
                    'cabezas' => ['nullable', 'integer', 'min:1'],
                    'observacion' => ['nullable', 'string', 'max:2000'],
                ], $mensajes + ['deposito_destino_id.required' => 'Elegí el depósito de destino.']);

                $tropa = Tropa::findOrFail($d['tropa_id']);
                $destino = $this->hacienda->trasladar($tropa, (int) $d['deposito_destino_id'], $d['cabezas'] ?? null, $request->input('fecha'), $d['observacion'] ?? null, $userId, $origen);

                $mensaje = $destino->is($tropa)
                    ? "Traslado registrado: la tropa {$tropa->codigo} ahora está en {$destino->deposito->nombre}."
                    : "Traslado registrado: {$d['cabezas']} cabezas de {$tropa->codigo} formaron la tropa {$destino->codigo}.";

                // Si la mandó a un campo que no tiene asignado, ya no puede abrir esa ficha:
                // vuelve a la tropa que le quedó o, si se fue entera, al listado.
                if (! $this->puedeVerTropa($destino)) {
                    return ($destino->is($tropa)
                        ? redirect()->route('ganaderia.tropas.index')
                        : redirect()->route('ganaderia.tropas.show', $tropa))->with('success', $mensaje . ' Ahora la ve el encargado de ese campo.');
                }

                return redirect()->route('ganaderia.tropas.show', $destino)->with('success', $mensaje);

            case 'mortandad':
                $d = $request->validate([
                    'tropa_id' => $reglaTropa,
                    'cabezas' => ['required', 'integer', 'min:1'],
                    'causa_mortandad_id' => ['required', 'exists:causas_mortandad,id'],
                    'observacion' => ['nullable', 'string', 'max:2000'],
                ], $mensajes + ['causa_mortandad_id.required' => 'Elegí la causa.']);

                $tropa = Tropa::findOrFail($d['tropa_id']);
                $this->hacienda->mortandad($tropa, (int) $d['cabezas'], $request->input('fecha'), (int) $d['causa_mortandad_id'], $d['observacion'] ?? null, $userId, $origen);

                return redirect()->route('ganaderia.tropas.show', $tropa)->with('success', "Mortandad registrada: {$d['cabezas']} cabezas en la tropa {$tropa->codigo}.");

            case 'salida':
                $d = $request->validate($comunes + $precios + [
                    'tropa_id' => $reglaTropa,
                    'subtipo' => ['required', Rule::in(array_keys(Ganaderia::TIPOS_SALIDA))],
                    'cabezas' => ['required', 'integer', 'min:1'],
                    'kilos' => ['nullable', 'numeric', 'min:1', 'max:999999999'],
                    'cliente_id' => ['nullable', 'exists:organizaciones,id'],
                    'consignatario_id' => ['nullable', 'exists:organizaciones,id'],
                    'destino' => ['nullable', 'string', 'max:200'],
                ], $mensajes + ['subtipo.required' => 'Elegí el tipo de salida.']);

                $tropa = Tropa::findOrFail($d['tropa_id']);
                $d['fecha'] = $request->input('fecha');
                $d['origen_carga'] = $origen;
                if (! in_array($d['subtipo'], Ganaderia::SALIDAS_CON_PRECIO, true)) {
                    unset($d['precio_kg'], $d['importe']);   // devolución y consumo no tienen precio de venta
                }

                // Carencia: si la tropa va a faena y todavía no cumplió el retiro de un producto, hay que confirmarlo
                if (in_array($d['subtipo'], Ganaderia::SALIDAS_CON_CARENCIA, true) && ($car = $this->sanidad->carenciaVigente($tropa, $d['fecha']))) {
                    $aviso = 'La tropa ' . $tropa->codigo . ' está en carencia hasta el ' . $car->carencia_hasta->format('d/m/Y') . ' (' . $car->descripcion . ', aplicado el ' . $car->fecha->format('d/m/Y') . ').';
                    if (! $request->boolean('confirma_carencia')) {
                        return back()->withInput()->withErrors(['confirma_carencia' => $aviso . ' Si igual sale, tildá la confirmación.']);
                    }
                    $d['observacion'] = trim(($d['observacion'] ?? '') . "
" . 'Salida con carencia confirmada al cargar. ' . $aviso);
                }

                $this->hacienda->salida($tropa, $d, $userId);

                return redirect()->route('ganaderia.tropas.show', $tropa)->with('success', "Salida registrada: {$d['cabezas']} cabezas de la tropa {$tropa->codigo}.");

            case 'alimentacion':
                $d = $request->validate([
                    'tropa_id' => $reglaTropa,
                    'alimento_id' => ['required', Rule::exists('alimentos', 'id')->where('activo', true)],
                    'cantidad' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
                    'precio_unitario' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
                    'observacion' => ['nullable', 'string', 'max:2000'],
                ], $mensajes + [
                    'alimento_id.required' => 'Elegí el alimento. Si falta, el administrador lo agrega en ABM → Ganadería → Alimentos.',
                    'cantidad.required' => 'Indicá la cantidad entregada.',
                ]);

                $tropa = Tropa::findOrFail($d['tropa_id']);
                $d['fecha'] = $request->input('fecha');
                $d['origen_carga'] = $origen;
                $a = $this->alimentacion->registrar($tropa, $d, $userId);

                $mensaje = "Alimentación registrada en la tropa {$tropa->codigo}: {$a->cantidad_texto} de {$a->alimento->nombre}";
                $mensaje .= $a->importe !== null ? ' por $ ' . number_format((float) $a->importe, 0, ',', '.') . '.' : ', sin precio (el administrador lo puede cargar en el catálogo).';

                return redirect()->route('ganaderia.tropas.show', $tropa)->with('success', $mensaje);

            case 'sanidad':
                $d = $request->validate([
                    'tropa_id' => $reglaTropa,
                    'subtipo' => ['required', Rule::in(array_keys(Ganaderia::TIPOS_TRATAMIENTO))],
                    'producto_sanitario_id' => ['nullable', 'exists:productos_sanitarios,id'],
                    'cabezas' => ['nullable', 'integer', 'min:1'],
                    'dosis' => ['nullable', 'numeric', 'min:0', 'max:99999'],
                    'unidad' => ['nullable', 'string', 'max:20'],
                    'cantidad_total' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
                    'via' => ['nullable', Rule::in(array_keys(Ganaderia::VIAS_APLICACION))],
                    'motivo' => ['nullable', 'required_if:subtipo,curativo', 'string', 'max:200'],
                    'responsable' => ['nullable', 'string', 'max:100'],
                    'veterinario_id' => ['nullable', 'exists:organizaciones,id'],
                    'lote_medicamento' => ['nullable', 'string', 'max:60'],
                    'vencimiento_medicamento' => ['nullable', 'date'],
                    'dias_carencia' => ['nullable', 'integer', 'min:0', 'max:999'],
                    'costo' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
                    'proxima_fecha' => ['nullable', 'date'],
                    'proxima_descripcion' => ['nullable', 'string', 'max:150'],
                    'observacion' => ['nullable', 'string', 'max:2000'],
                ], $mensajes + [
                    'subtipo.required' => 'Elegí el tipo de intervención.',
                    'motivo.required_if' => 'En un tratamiento curativo indicá el motivo o diagnóstico.',
                ]);

                if (empty($d['producto_sanitario_id']) && ! in_array($d['subtipo'], ['control', 'otro'], true)) {
                    return back()->withInput()->withErrors(['producto_sanitario_id' => 'Elegí el producto aplicado. Si falta, el administrador lo agrega en ABM → Ganadería.']);
                }

                $tropa = Tropa::findOrFail($d['tropa_id']);
                $d['tipo'] = $d['subtipo'];
                $d['fecha'] = $request->input('fecha');
                $d['origen_carga'] = $origen;
                $t = $this->sanidad->registrar($tropa, $d, $userId);

                $mensaje = "Sanidad registrada en la tropa {$tropa->codigo}: {$t->tipo_label} ({$t->descripcion}) a {$t->cabezas} cabezas.";
                if ($t->carencia_hasta) {
                    $mensaje .= ' En carencia hasta el ' . $t->carencia_hasta->format('d/m/Y') . '.';
                }

                return redirect()->route('ganaderia.tropas.show', $tropa)->with('success', $mensaje);

            case 'pesada':
                $d = $request->validate([
                    'tropa_id' => $reglaTropa,
                    'cabezas' => ['required', 'integer', 'min:1'],
                    'kilos' => ['required', 'numeric', 'min:1', 'max:999999999'],
                    'desbaste_pct' => ['nullable', 'numeric', 'min:0', 'max:20'],
                    'observacion' => ['nullable', 'string', 'max:2000'],
                ], $mensajes + [
                    'cabezas.required' => 'Indicá cuántas cabezas se pesaron.',
                    'kilos.required' => 'Indicá los kilos que marcó la balanza.',
                    'desbaste_pct.max' => 'El desbaste no puede superar el 20 %.',
                ]);

                $tropa = Tropa::findOrFail($d['tropa_id']);
                $d['fecha'] = $request->input('fecha');
                $d['origen_carga'] = $origen;
                $pesada = $this->hacienda->pesada($tropa, $d, $userId);

                return redirect()->route('ganaderia.tropas.show', $tropa)
                    ->with('success', "Pesada registrada en la tropa {$tropa->codigo}: " . number_format((float) $pesada->peso_promedio, 1, ',', '.') . ' kg por cabeza.');

            case 'cambio_categoria':
                $d = $request->validate([
                    'tropa_id' => $reglaTropa,
                    'categoria_nueva_id' => ['required', 'exists:categorias,id'],
                    'cabezas' => ['nullable', 'integer', 'min:1'],
                    'observacion' => ['nullable', 'string', 'max:2000'],
                ], $mensajes + ['categoria_nueva_id.required' => 'Elegí la categoría nueva.']);

                $tropa = Tropa::findOrFail($d['tropa_id']);
                $resultado = $this->hacienda->cambiarCategoria($tropa, (int) $d['categoria_nueva_id'], $d['cabezas'] ?? null, $request->input('fecha'), $d['observacion'] ?? null, $userId, $origen);

                return redirect()->route('ganaderia.tropas.show', $resultado)->with('success', "Cambio de categoría registrado en la tropa {$resultado->codigo}.");

            case 'ajuste':
                $d = $request->validate([
                    'tropa_id' => $reglaTropa,
                    'cabezas' => ['nullable', 'integer', 'between:-1000000,1000000'],
                    'kilos' => ['nullable', 'numeric', 'between:-999999999,999999999'],
                    'observacion' => ['required', 'string', 'max:2000'],
                ], $mensajes);

                if ((int) ($d['cabezas'] ?? 0) === 0 && (float) ($d['kilos'] ?? 0) == 0.0) {
                    return back()->withInput()->withErrors(['cabezas' => 'Indicá cuántas cabezas o kilos hay que sumar o restar.']);
                }

                $tropa = Tropa::findOrFail($d['tropa_id']);
                $this->hacienda->ajuste($tropa, (int) ($d['cabezas'] ?? 0), (float) ($d['kilos'] ?? 0), $request->input('fecha'), $d['observacion'], $userId, $origen);

                return redirect()->route('ganaderia.tropas.show', $tropa)->with('success', "Ajuste registrado en la tropa {$tropa->codigo}.");
        }

        abort(422);
    }

    /** Detalle de un movimiento: todos sus datos, quién lo cargó y quién lo corrigió. */
    public function show(HaciendaMovimiento $movimiento)
    {
        $this->autorizarMovimiento($movimiento);
        $movimiento->load(['tropa.establecimiento', 'tropa.deposito', 'categoria', 'establecimiento', 'deposito', 'causaMortandad',
            'vendedor', 'consignatario', 'cliente', 'user', 'editor', 'pesada', 'tropaRelacionada']);

        return view('ganaderia.movimientos.show', [
            'm' => $movimiento,
            'renglones' => $this->hacienda->renglonesDe($movimiento)->load(['tropa', 'deposito.establecimiento', 'categoria']),
            'puedeAnular' => $this->hacienda->puedeAnular($movimiento),
        ]);
    }

    /** Solo el administrador (lo controla la ruta). */
    public function edit(HaciendaMovimiento $movimiento)
    {
        $this->autorizarMovimiento($movimiento);

        // La pesada de control tiene su propia pantalla
        if ($movimiento->tipo === 'pesada' && $movimiento->pesada) {
            return redirect()->route('ganaderia.pesadas.edit', $movimiento->pesada);
        }
        // El ajuste automático de peso de una venta se corrige desde la venta
        if ($movimiento->tipo === 'ajuste' && $movimiento->subtipo === 'peso' && $movimiento->grupo
            && ($venta = HaciendaMovimiento::where('grupo', $movimiento->grupo)->where('tipo', 'salida')->first())) {
            return redirect()->route('ganaderia.movimientos.edit', $venta);
        }

        $movimiento->load(['tropa.establecimiento', 'tropa.deposito', 'user', 'editor', 'pesada', 'causaMortandad']);

        return view('ganaderia.movimientos.editar', [
            'm' => $movimiento,
            'renglones' => $this->hacienda->renglonesDe($movimiento)->load('tropa'),
            'cantidades' => $this->hacienda->cantidadesEditables($movimiento),
            'puedeAnular' => $this->hacienda->puedeAnular($movimiento),
            'causas' => CausaMortandad::where('activo', true)->orWhere('id', $movimiento->causa_mortandad_id)->orderBy('orden')->orderBy('nombre')->get(),
            'tiposSalida' => Ganaderia::TIPOS_SALIDA,
            'salidasConPrecio' => Ganaderia::SALIDAS_CON_PRECIO,
            'documentos' => Ganaderia::DOCUMENTOS,
        ]);
    }

    /** Solo el administrador (lo controla la ruta). */
    public function update(Request $request, HaciendaMovimiento $movimiento)
    {
        $this->autorizarMovimiento($movimiento);
        abort_if($movimiento->tipo === 'pesada' && $movimiento->pesada, 422);

        $tipo = $movimiento->tipo;
        $cantidades = $this->hacienda->cantidadesEditables($movimiento);
        $org = ['nullable', 'exists:organizaciones,id'];

        $reglas = [
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'observacion' => [$tipo === 'ajuste' ? 'required' : 'nullable', 'string', 'max:2000'],
        ];
        if (in_array($tipo, ['ingreso', 'apertura', 'salida'], true)) {
            $reglas += [
                'transportista' => ['nullable', 'string', 'max:100'],
                'patente' => ['nullable', 'string', 'max:50'],
                'documento_tipo' => ['nullable', Rule::in(Ganaderia::DOCUMENTOS)],
                'documento_numero' => ['nullable', 'string', 'max:60'],
                'consignatario_id' => $org,
                'precio_kg' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
                'importe' => ['nullable', 'numeric', 'min:0', 'max:99999999999'],
            ];
        }
        if (in_array($tipo, ['ingreso', 'apertura'], true)) {
            $reglas['vendedor_id'] = $org;
        }
        if ($tipo === 'salida') {
            $reglas += [
                'subtipo' => ['required', Rule::in(array_keys(Ganaderia::TIPOS_SALIDA))],
                'cliente_id' => $org,
                'destino' => ['nullable', 'string', 'max:200'],
            ];
        }
        if ($tipo === 'mortandad') {
            $reglas['causa_mortandad_id'] = ['required', 'exists:causas_mortandad,id'];
        }
        if ($cantidades) {
            $reglas += match ($tipo) {
                'ingreso', 'apertura' => ['cabezas' => ['required', 'integer', 'min:1', 'max:1000000'], 'kilos' => ['nullable', 'numeric', 'min:0', 'max:999999999']],
                'mortandad' => ['cabezas' => ['required', 'integer', 'min:1']],
                'ajuste' => ['cabezas' => ['nullable', 'integer', 'between:-1000000,1000000'], 'kilos' => ['nullable', 'numeric', 'between:-999999999,999999999']],
            };
        }

        $d = $request->validate($reglas, [
            'fecha.before_or_equal' => 'La fecha no puede ser posterior a hoy.',
            'observacion.required' => 'En un ajuste hay que explicar el motivo.',
            'cabezas.required' => 'Indicá la cantidad de cabezas.',
            'causa_mortandad_id.required' => 'Elegí la causa.',
        ]);
        if ($cantidades && ! array_key_exists('cabezas', $d)) {
            $d['cabezas'] = null;   // ajuste solo de kilos
        }

        $this->hacienda->actualizarMovimiento($movimiento, $d, $request->user()->id);

        return redirect()->route('ganaderia.movimientos.show', $movimiento)->with('success', 'Movimiento corregido.');
    }

    /** El movimiento está en un campo que el usuario no tiene asignado: 403. */
    private function autorizarMovimiento(HaciendaMovimiento $m): void
    {
        abort_unless(auth()->user()->puedeVerEstablecimiento($m->establecimiento_id), 403, 'Este movimiento es de un establecimiento que no tenés asignado.');
    }

    /** Solo el administrador (lo controla la ruta). */
    public function destroy(HaciendaMovimiento $movimiento)
    {
        $tropaId = $movimiento->tropa_id;
        $this->hacienda->eliminar($movimiento);

        $destino = Tropa::find($tropaId)
            ? redirect()->route('ganaderia.tropas.show', $tropaId)
            : redirect()->route('ganaderia.tropas.index');

        return $destino->with('success', 'Movimiento eliminado.');
    }

    /**
     * Completa o corrige el precio de una compra (ingreso o apertura) o de una venta.
     * Solo el administrador (lo controla la ruta).
     */
    public function precio(Request $request, HaciendaMovimiento $movimiento)
    {
        $conPrecio = $movimiento->tipo === 'apertura'
            || ($movimiento->tipo === 'ingreso' && in_array($movimiento->subtipo, Ganaderia::INGRESOS_CON_PRECIO, true))
            || ($movimiento->tipo === 'salida' && in_array($movimiento->subtipo, Ganaderia::SALIDAS_CON_PRECIO, true));
        abort_unless($conPrecio, 422);

        $d = $request->validate([
            'precio_kg' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'importe' => ['nullable', 'numeric', 'min:0', 'max:99999999999'],
        ]);

        $this->hacienda->actualizarPrecio($movimiento, $d + ['updated_by' => $request->user()->id]);

        return redirect()->route('ganaderia.tropas.show', $movimiento->tropa_id)->with('success', 'Precio actualizado.');
    }

    /** Buscador de organizaciones (vendedor, consignatario, cliente, propietario): hay miles. */
    public function buscarOrganizaciones(Request $request)
    {
        $q = trim((string) $request->input('q'));

        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        return response()->json(
            Organizacion::where('activo', true)
                ->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('codigo', 'like', "%{$q}%"))
                ->orderBy('name')
                ->limit(15)
                ->get(['id', 'name', 'codigo'])
        );
    }

    /**
     * Aviso por mail del ingreso (a quien cargó, con copia a logística), como hacía "Nueva Hacienda".
     * Está APAGADO por defecto. Para encenderlo, agregar en el .env: GANADERIA_AVISAR_INGRESO=true
     */
    private function avisarIngreso(Tropa $tropa, Request $request): void
    {
        if (! config('services.ganaderia.avisar_ingreso') || ! $request->user()?->email) {
            return;
        }

        try {
            Mail::to($request->user()->email)
                ->cc('logistica@taguay.com.ar')
                ->send(new IngresoHaciendaMail($tropa));
        } catch (\Throwable $e) {
            // Un problema con el correo no debe impedir registrar el ingreso
            Log::warning('No se pudo enviar el mail de ingreso de hacienda', ['tropa' => $tropa->codigo, 'error' => $e->getMessage()]);
        }
    }
}

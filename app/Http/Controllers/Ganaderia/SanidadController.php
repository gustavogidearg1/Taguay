<?php

namespace App\Http\Controllers\Ganaderia;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Ganaderia\Concerns\LimitaPorEstablecimiento;
use App\Models\ProductoSanitario;
use App\Models\Tratamiento;
use App\Services\Ganaderia\PesoService;
use App\Services\Ganaderia\SanidadService;
use App\Support\Ganaderia;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sanidad: listado de tratamientos (con Excel), alertas sanitarias y acciones sobre un tratamiento.
 * El tratamiento se carga desde "Cargar movimiento" → Sanidad; las reglas están en SanidadService.
 */
class SanidadController extends Controller
{
    use LimitaPorEstablecimiento;

    public function __construct(private SanidadService $sanidad)
    {
    }

    public function index(Request $request)
    {
        return view('ganaderia.sanidad.index', [
            'tratamientos' => $this->consulta($request)->paginate(30)->withQueryString(),
            'costoTotal' => (float) $this->consulta($request)->sum('costo'),
            'tipos' => Ganaderia::TIPOS_TRATAMIENTO,
            'establecimientos' => $this->establecimientosVisibles()->whereHas('depositos')->get(),
        ]);
    }

    public function exportar(Request $request): StreamedResponse
    {
        $filas = $this->consulta($request)->get();
        $dec = fn ($v, $d = 2) => $v === null ? '' : number_format((float) $v, $d, ',', '');
        $fecha = fn ($v) => $v ? $v->format('d/m/Y') : '';

        return response()->streamDownload(function () use ($filas, $dec, $fecha) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // BOM: para que Excel lea bien las tildes
            fputcsv($out, ['Fecha', 'Tropa', 'Categoria', 'Establecimiento', 'Deposito', 'Tipo', 'Producto', 'Principio_activo', 'Cabezas_tratadas', 'Cabezas_tropa', 'Dosis', 'Unidad', 'Cantidad_total', 'Via', 'Motivo', 'Responsable', 'Veterinario', 'Lote_medicamento', 'Vencimiento_medicamento', 'Dias_carencia', 'Carencia_hasta', 'Costo', 'Costo_por_cabeza', 'Proxima_fecha', 'Proxima_descripcion', 'Proxima_estado', 'Observacion', 'Cargo'], ';');

            foreach ($filas as $t) {
                fputcsv($out, [
                    $fecha($t->fecha), $t->tropa->codigo ?? '', $t->tropa->categoria->nombre ?? '', $t->tropa->establecimiento->nombre ?? '', $t->tropa->deposito->nombre ?? '',
                    $t->tipo_label, $t->producto->nombre ?? '', $t->producto->principio_activo ?? '', $t->cabezas, $t->cabezas_tropa,
                    $dec($t->dosis), $t->unidad ?? '', $dec($t->cantidad_total), $t->via_label ?? '', $t->motivo ?? '', $t->responsable ?? '', $t->veterinario->name ?? '',
                    $t->lote_medicamento ?? '', $fecha($t->vencimiento_medicamento), $t->dias_carencia, $fecha($t->carencia_hasta),
                    $dec($t->costo), $t->costo !== null && $t->cabezas > 0 ? $dec($t->costo / $t->cabezas) : '',
                    $fecha($t->proxima_fecha), $t->proxima_descripcion ?? '', $t->proxima_estado ?? '', $t->observacion ?? '', $t->user->name ?? '',
                ], ';');
            }
            fclose($out);
        }, 'sanidad_' . now()->toDateString() . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function alertas()
    {
        $alertas = $this->sanidad->alertas($this->alcance());

        return view('ganaderia.sanidad.alertas', [
            'alertas' => $alertas,
            'urgentes' => $alertas->whereIn('nivel', ['danger', 'warning'])->count(),
        ]);
    }

    /** La próxima aplicación no se va a hacer: deja de aparecer en las alertas. */
    public function descartarProxima(Tratamiento $tratamiento)
    {
        $this->autorizarTropa($tratamiento->tropa);
        abort_unless($tratamiento->proxima_estado === 'pendiente', 422);
        $this->sanidad->descartarProxima($tratamiento);

        return back()->with('success', 'La próxima aplicación quedó descartada.');
    }

    /**
     * Detalle de un tratamiento y la situación de su tropa: stock, peso, carencia vigente,
     * próximas aplicaciones, costo sanitario e historial sanitario (propio y heredado).
     */
    public function show(Tratamiento $tratamiento, PesoService $peso)
    {
        $tropa = $tratamiento->tropa;
        $this->autorizarTropa($tropa);
        $tratamiento->load(['producto', 'veterinario', 'user', 'editor']);
        $tropa->load(['categoria', 'establecimiento', 'deposito', 'propietario']);

        $historial = $this->sanidad->tratamientosDeLaTropa($tropa);
        $cabezas = $tropa->cabezas();

        return view('ganaderia.sanidad.show', [
            't' => $tratamiento,
            'tropa' => $tropa,
            'cabezas' => $cabezas,
            'kilos' => $tropa->kilos(),
            'peso' => $peso->evolucion($tropa)['resumen'],
            'historial' => $historial,
            'carencia' => $this->sanidad->carenciaVigente($tropa),
            'pendientes' => $historial->where('proxima_estado', 'pendiente')->sortBy('proxima_fecha')->values(),
            'costoSanitario' => $this->sanidad->costo($historial),
            // La próxima de este tratamiento la cumplió otro, o este cumplió la de otros
            'resueltaPor' => $tratamiento->proxima_resuelta_por ? Tratamiento::with('producto', 'tropa')->find($tratamiento->proxima_resuelta_por) : null,
            'resolvio' => Tratamiento::with('producto', 'tropa')->where('proxima_resuelta_por', $tratamiento->id)->orderBy('fecha')->get(),
        ]);
    }

    /** Formulario para corregir un tratamiento. Solo el administrador (lo controla la ruta). */
    public function edit(Tratamiento $tratamiento)
    {
        $this->autorizarTropa($tratamiento->tropa);

        return view('ganaderia.sanidad.editar', [
            't' => $tratamiento->load(['tropa.establecimiento', 'tropa.deposito', 'veterinario', 'user', 'editor']),
            // Los activos y, si ya no está activo, el que tiene cargado
            'productos' => ProductoSanitario::where('activo', true)->orWhere('id', $tratamiento->producto_sanitario_id)->orderBy('nombre')->get(),
            'tipos' => Ganaderia::TIPOS_TRATAMIENTO,
            'vias' => Ganaderia::VIAS_APLICACION,
        ]);
    }

    /** Guarda la corrección. Solo el administrador (lo controla la ruta). */
    public function update(Request $request, Tratamiento $tratamiento)
    {
        $this->autorizarTropa($tratamiento->tropa);

        $d = $request->validate([
            'fecha' => ['required', 'date', 'before_or_equal:today'],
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
        ], [
            'fecha.before_or_equal' => 'La fecha no puede ser posterior a hoy.',
            'subtipo.required' => 'Elegí el tipo de intervención.',
            'motivo.required_if' => 'En un tratamiento curativo indicá el motivo o diagnóstico.',
        ]);

        if (empty($d['producto_sanitario_id']) && ! in_array($d['subtipo'], ['control', 'otro'], true)) {
            return back()->withInput()->withErrors(['producto_sanitario_id' => 'Elegí el producto aplicado.']);
        }

        $d['tipo'] = $d['subtipo'];
        $t = $this->sanidad->actualizar($tratamiento, $d, $request->user()->id);

        $mensaje = "Tratamiento corregido: {$t->tipo_label} ({$t->descripcion}) a {$t->cabezas} cabezas.";
        $mensaje .= $t->carencia_hasta ? ' En carencia hasta el ' . $t->carencia_hasta->format('d/m/Y') . '.' : ' Sin carencia.';

        return redirect()->route('ganaderia.tropas.show', $t->tropa_id)->with('success', $mensaje);
    }

    /** Solo el administrador (lo controla la ruta). */
    public function destroy(Tratamiento $tratamiento)
    {
        $tropaId = $tratamiento->tropa_id;
        $this->sanidad->eliminar($tratamiento);

        return redirect()->route('ganaderia.tropas.show', $tropaId)->with('success', 'Tratamiento eliminado.');
    }

    private function consulta(Request $request)
    {
        $tipo = array_key_exists((string) $request->input('tipo'), Ganaderia::TIPOS_TRATAMIENTO) ? $request->input('tipo') : null;

        return $this->limitarPorTropa(Tratamiento::with(['tropa.categoria', 'tropa.establecimiento', 'tropa.deposito', 'producto', 'veterinario', 'user']))
            ->when($tipo, fn ($q) => $q->where('tipo', $tipo))
            ->when($request->input('establecimiento_id'), fn ($q, $v) => $q->whereHas('tropa', fn ($t) => $t->where('establecimiento_id', $v)))
            ->when($request->input('desde'), fn ($q, $v) => $q->whereDate('fecha', '>=', $v))
            ->when($request->input('hasta'), fn ($q, $v) => $q->whereDate('fecha', '<=', $v))
            ->orderByDesc('fecha')->orderByDesc('id');
    }
}

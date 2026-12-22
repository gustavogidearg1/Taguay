<?php

namespace App\Http\Controllers\Ganaderia;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Ganaderia\Concerns\LimitaPorEstablecimiento;
use App\Models\Alimentacion;
use App\Models\Alimento;
use App\Services\Ganaderia\AlimentacionService;
use App\Services\Ganaderia\CostoService;
use App\Services\Ganaderia\PesoService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Alimentación: listado de entregas de alimento (con Excel) y eliminar una entrega.
 * La entrega se carga desde "Cargar movimiento" → Alimentación.
 */
class AlimentacionController extends Controller
{
    use LimitaPorEstablecimiento;

    public function __construct(private AlimentacionService $alimentacion)
    {
    }

    public function index(Request $request)
    {
        return view('ganaderia.alimentacion.index', [
            'entregas' => $this->consulta($request)->paginate(30)->withQueryString(),
            'totales' => $this->consulta($request)->reorder()->selectRaw('COALESCE(SUM(importe), 0) as importe, COALESCE(SUM(kilos), 0) as kilos, COUNT(*) as cantidad')->first(),
            'alimentos' => Alimento::orderBy('nombre')->get(),
            'establecimientos' => $this->establecimientosVisibles()->whereHas('depositos')->get(),
        ]);
    }

    public function exportar(Request $request): StreamedResponse
    {
        $filas = $this->consulta($request)->get();
        $dec = fn ($v, $d = 2) => $v === null ? '' : number_format((float) $v, $d, ',', '');

        return response()->streamDownload(function () use ($filas, $dec) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // BOM: para que Excel lea bien las tildes
            fputcsv($out, ['Fecha', 'Tropa', 'Categoria', 'Establecimiento', 'Deposito', 'Alimento', 'Tipo_alimento', 'Cantidad', 'Unidad', 'Kilos', 'Cabezas_tropa', 'Kilos_por_cabeza', 'Precio_unitario', 'Importe', 'Importe_por_cabeza', 'Observacion', 'Cargo'], ';');

            foreach ($filas as $a) {
                fputcsv($out, [
                    $a->fecha->format('d/m/Y'), $a->tropa->codigo ?? '', $a->tropa->categoria->nombre ?? '', $a->tropa->establecimiento->nombre ?? '', $a->tropa->deposito->nombre ?? '',
                    $a->alimento->nombre ?? '', $a->alimento->tipo_label ?? '', $dec($a->cantidad), $a->unidad, $dec($a->kilos), $a->cabezas_tropa, $dec($a->kilos_por_cabeza),
                    $dec($a->precio_unitario), $dec($a->importe), $a->importe !== null && $a->cabezas_tropa > 0 ? $dec($a->importe / $a->cabezas_tropa) : '',
                    $a->observacion ?? '', $a->user->name ?? '',
                ], ';');
            }
            fclose($out);
        }, 'alimentacion_' . now()->toDateString() . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Detalle de una entrega de alimento y la situación de su tropa: stock, peso, GMD,
     * conversión alimenticia, costo de alimentación e historial de entregas.
     */
    public function show(Alimentacion $alimentacion, PesoService $peso, CostoService $costos)
    {
        $tropa = $alimentacion->tropa;
        $this->autorizarTropa($tropa);
        $alimentacion->load(['alimento', 'user', 'editor']);
        $tropa->load(['categoria', 'establecimiento', 'deposito', 'propietario']);

        $historial = $tropa->alimentaciones()->with('alimento')->orderByDesc('fecha')->orderByDesc('id')->get();

        return view('ganaderia.alimentacion.show', [
            'a' => $alimentacion,
            'tropa' => $tropa,
            'cabezas' => $tropa->cabezas(),
            'kilos' => $tropa->kilos(),
            'peso' => $peso->evolucion($tropa)['resumen'],
            'historial' => $historial,
            'indicadores' => $costos->tropa($tropa)['indicadores'],
        ]);
    }

    /** Formulario para corregir una entrega. Solo el administrador (lo controla la ruta). */
    public function edit(Alimentacion $alimentacion)
    {
        $this->autorizarTropa($alimentacion->tropa);

        return view('ganaderia.alimentacion.editar', [
            'a' => $alimentacion->load(['tropa.establecimiento', 'tropa.deposito', 'alimento', 'user', 'editor']),
            // Los activos y, si ya no está activo, el que tiene cargado
            'alimentos' => Alimento::where('activo', true)->orWhere('id', $alimentacion->alimento_id)->orderBy('nombre')->get(),
        ]);
    }

    /** Guarda la corrección. Solo el administrador (lo controla la ruta). */
    public function update(Request $request, Alimentacion $alimentacion)
    {
        $this->autorizarTropa($alimentacion->tropa);

        $d = $request->validate([
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'alimento_id' => ['required', Rule::exists('alimentos', 'id')->where(fn ($q) => $q->where('activo', true)->orWhere('id', $alimentacion->alimento_id))],
            'cantidad' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'precio_unitario' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'observacion' => ['nullable', 'string', 'max:2000'],
        ], [
            'fecha.before_or_equal' => 'La fecha no puede ser posterior a hoy.',
            'alimento_id.required' => 'Elegí el alimento.',
            'cantidad.required' => 'Indicá la cantidad entregada.',
        ]);

        $a = $this->alimentacion->actualizar($alimentacion, $d, $request->user()->id);

        $mensaje = "Entrega corregida: {$a->cantidad_texto} de {$a->alimento->nombre}";
        $mensaje .= $a->importe !== null ? ' por $ ' . number_format((float) $a->importe, 0, ',', '.') . '.' : ', sin precio.';

        return redirect()->route('ganaderia.tropas.show', $a->tropa_id)->with('success', $mensaje);
    }

    /** Solo el administrador (lo controla la ruta). */
    public function destroy(Alimentacion $alimentacion)
    {
        $tropaId = $alimentacion->tropa_id;
        $this->alimentacion->eliminar($alimentacion);

        return redirect()->route('ganaderia.tropas.show', $tropaId)->with('success', 'Entrega de alimento eliminada.');
    }

    private function consulta(Request $request)
    {
        return $this->limitarPorTropa(Alimentacion::with(['tropa.categoria', 'tropa.establecimiento', 'tropa.deposito', 'alimento', 'user']))
            ->when($request->input('alimento_id'), fn ($q, $v) => $q->where('alimento_id', $v))
            ->when($request->input('establecimiento_id'), fn ($q, $v) => $q->whereHas('tropa', fn ($t) => $t->where('establecimiento_id', $v)))
            ->when($request->input('desde'), fn ($q, $v) => $q->whereDate('fecha', '>=', $v))
            ->when($request->input('hasta'), fn ($q, $v) => $q->whereDate('fecha', '<=', $v))
            ->orderByDesc('fecha')->orderByDesc('id');
    }
}

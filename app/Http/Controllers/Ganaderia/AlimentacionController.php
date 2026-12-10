<?php

namespace App\Http\Controllers\Ganaderia;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Ganaderia\Concerns\LimitaPorEstablecimiento;
use App\Models\Alimentacion;
use App\Models\Alimento;
use App\Services\Ganaderia\AlimentacionService;
use Illuminate\Http\Request;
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

<?php

namespace App\Http\Controllers\Ganaderia;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Ganaderia\Concerns\LimitaPorEstablecimiento;
use App\Models\Tratamiento;
use App\Services\Ganaderia\SanidadService;
use App\Support\Ganaderia;
use Illuminate\Http\Request;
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

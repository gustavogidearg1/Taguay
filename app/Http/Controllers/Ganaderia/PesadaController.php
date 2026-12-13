<?php

namespace App\Http\Controllers\Ganaderia;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Ganaderia\Concerns\LimitaPorEstablecimiento;
use App\Models\HaciendaMovimiento;
use App\Models\Pesada;
use App\Models\Tropa;
use App\Services\Ganaderia\HaciendaService;
use App\Services\Ganaderia\PesoService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pesadas y GMD: el tablero de engorde (una fila por tropa), la descarga a Excel y la corrección
 * de una pesada (solo el administrador).
 * La pesada se carga desde "Cargar movimiento"; los cálculos están en PesoService.
 */
class PesadaController extends Controller
{
    use LimitaPorEstablecimiento;

    public function __construct(private PesoService $peso, private HaciendaService $hacienda)
    {
    }

    public function index(Request $request)
    {
        $filas = $this->filas($request);

        return view('ganaderia.pesadas.index', [
            'filas' => $filas,
            'establecimientos' => $this->establecimientosVisibles()->whereHas('depositos')->get(),
            'estado' => $this->estado($request),
            'conPesadas' => $filas->where('resumen.pesadas', '>', 0)->count(),
        ]);
    }

    /** Una fila por cada punto de peso de cada tropa, para analizar en Excel o Power BI. */
    public function exportar(Request $request): StreamedResponse
    {
        $filas = $this->filas($request);
        $dec = fn ($v, $d = 1) => $v === null ? '' : number_format((float) $v, $d, ',', '');

        return response()->streamDownload(function () use ($filas, $dec) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // BOM: para que Excel lea bien las tildes
            fputcsv($out, ['Tropa', 'Nombre', 'Categoria', 'Establecimiento', 'Deposito', 'Tenencia', 'Fecha', 'Tipo', 'Cabezas_pesadas', 'Cabezas_tropa', 'Kilos_balanza', 'Desbaste_pct', 'Kilos_netos', 'Kg_por_cabeza', 'Dias', 'Ganancia_kg_cabeza', 'GMD_kg_dia', 'Proyectado_kg', 'Desvio_kg', 'Cargo'], ';');

            foreach ($filas as $f) {
                $t = $f['tropa'];
                foreach ($f['puntos'] as $p) {
                    $pes = $p['pesada'];
                    fputcsv($out, [
                        $t->codigo, $t->nombre ?? '', $t->categoria->nombre ?? '', $t->establecimiento->nombre ?? '', $t->deposito->nombre ?? '', $t->tenencia_label,
                        $p['fecha']->format('d/m/Y'), $p['etiqueta'], $p['cabezas_pesadas'] ?? '', $p['cabezas_tropa'],
                        $pes ? $dec($pes->kilos_balanza, 2) : '', $pes ? $dec($pes->desbaste_pct, 2) : '', $pes ? $dec($pes->kilos_netos, 2) : '',
                        $dec($p['promedio'], 2), $p['dias'] ?? '', $dec($p['ganancia'], 2), $dec($p['gmd'], 3), $dec($p['proyectado']), $dec($p['desvio']),
                        $pes?->user->name ?? '',
                    ], ';');
                }
            }
            fclose($out);
        }, 'pesadas_gmd_' . now()->toDateString() . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Formulario para corregir una pesada. Solo el administrador (lo controla la ruta). */
    public function edit(Pesada $pesada)
    {
        $this->autorizarTropa($pesada->tropa);

        // Movimientos posteriores que no son pesadas: si hay, los kilos ya no se pueden corregir
        $otrosPosteriores = HaciendaMovimiento::where('tropa_id', $pesada->tropa_id)
            ->where('id', '>', $pesada->movimiento_id)
            ->where('tipo', '!=', 'pesada')
            ->orderBy('id')->get();

        return view('ganaderia.pesadas.editar', [
            'p' => $pesada->load(['tropa.establecimiento', 'tropa.deposito', 'user', 'editor']),
            'otrosPosteriores' => $otrosPosteriores,
        ]);
    }

    /** Guarda la corrección. Solo el administrador (lo controla la ruta). */
    public function update(Request $request, Pesada $pesada)
    {
        $this->autorizarTropa($pesada->tropa);

        $d = $request->validate([
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'cabezas' => ['required', 'integer', 'min:1'],
            'kilos' => ['required', 'numeric', 'min:1', 'max:999999999'],
            'desbaste_pct' => ['nullable', 'numeric', 'min:0', 'max:20'],
            'observacion' => ['nullable', 'string', 'max:2000'],
        ], [
            'fecha.before_or_equal' => 'La fecha no puede ser posterior a hoy.',
            'cabezas.required' => 'Indicá cuántas cabezas se pesaron.',
            'kilos.required' => 'Indicá los kilos que marcó la balanza.',
            'desbaste_pct.max' => 'El desbaste no puede superar el 20 %.',
        ]);

        $p = $this->hacienda->actualizarPesada($pesada, $d, $request->user()->id);

        return redirect()->route('ganaderia.tropas.show', $p->tropa_id)
            ->with('success', 'Pesada corregida: ' . number_format((float) $p->peso_promedio, 1, ',', '.') . ' kg por cabeza.');
    }

    private function estado(Request $request): string
    {
        return in_array($request->input('estado'), ['activa', 'cerrada', 'todas'], true) ? $request->input('estado') : 'activa';
    }

    /** Tropas con su evolución de peso ya calculada. */
    private function filas(Request $request)
    {
        $estado = $this->estado($request);

        return $this->limitar(Tropa::with(['categoria', 'establecimiento', 'deposito']))
            ->when($estado !== 'todas', fn ($q) => $q->where('estado', $estado))
            ->when($request->input('establecimiento_id'), fn ($q, $v) => $q->where('establecimiento_id', $v))
            ->orderBy('codigo')
            ->get()
            ->map(fn (Tropa $t) => ['tropa' => $t, 'cabezas' => $t->cabezas()] + $this->peso->evolucion($t));
    }
}

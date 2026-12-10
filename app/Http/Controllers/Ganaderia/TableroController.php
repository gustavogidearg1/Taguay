<?php

namespace App\Http\Controllers\Ganaderia;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Ganaderia\Concerns\LimitaPorEstablecimiento;
use App\Services\Ganaderia\TableroService;
use App\Support\Ganaderia;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Tablero de Dirección de Ganadería (permiso reporte_ganadero): stock de hacienda y su
 * evolución en un período. Se entra desde el menú Ganadería; la tarjeta del Home sigue
 * abriendo el Power BI "Resultado Ganadero" (ruta ganadero.index), que también tiene un botón acá.
 */
class TableroController extends Controller
{
    use LimitaPorEstablecimiento;

    /** Máximo de meses que muestra el tablero (5 años). */
    private const MAX_MESES = 60;

    public function __construct(private TableroService $tablero)
    {
    }

    public function index(Request $request)
    {
        $filtros = $this->filtros($request);

        return view('ganaderia.tablero', [
            'filtros' => $filtros,
            'datos' => $this->tablero->datos($filtros),
            'atajos' => $this->atajos(),
            // Día en que arrancó el módulo con el stock inicial (Apertura): antes no hay datos.
            'inicioModulo' => $this->limitar(DB::table('hacienda_movimientos'))->where('tipo', 'apertura')->min('fecha'),
            'establecimientos' => $this->establecimientosVisibles()->get(),
            'tenencias' => Ganaderia::TENENCIAS,
        ]);
    }

    /**
     * Exporta el stock al cierre de cada mes, por establecimiento, categoría y tenencia.
     * Una fila por combinación: sirve para tablas dinámicas en Excel o para Power BI.
     */
    public function exportar(Request $request): StreamedResponse
    {
        $filtros = $this->filtros($request);
        $evolucion = $this->tablero->evolucion($filtros);
        $hasta = Carbon::parse($filtros['hasta']);

        return response()->streamDownload(function () use ($evolucion, $hasta) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // BOM: para que Excel lea bien las tildes
            fputcsv($out, ['Mes', 'Fecha_corte', 'Establecimiento', 'Categoria', 'Grupo', 'Tenencia', 'Cabezas', 'Kilos', 'Kg_por_cabeza'], ';');

            foreach ($evolucion as $mes => $filas) {
                $corte = Carbon::parse($mes . '-01')->endOfMonth();
                if ($corte->gt($hasta)) {
                    $corte = $hasta;
                }
                usort($filas, fn ($a, $b) => [$a['establecimiento'], $a['orden'], $a['categoria'], $a['tenencia']] <=> [$b['establecimiento'], $b['orden'], $b['categoria'], $b['tenencia']]);
                foreach ($filas as $f) {
                    fputcsv($out, [
                        $mes,
                        $corte->format('d/m/Y'),
                        $f['establecimiento'],
                        $f['categoria'],
                        $f['grupo'],
                        Ganaderia::TENENCIAS[$f['tenencia']] ?? $f['tenencia'],
                        $f['cabezas'],
                        number_format($f['kilos'], 2, ',', ''),
                        $f['cabezas'] > 0 ? number_format($f['kilos'] / $f['cabezas'], 1, ',', '') : '',
                    ], ';');
                }
            }
            fclose($out);
        }, 'evolucion_stock_hacienda_' . $filtros['desde'] . '_' . $filtros['hasta'] . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Período elegido: por defecto, los últimos 12 meses. Nunca futuro ni más largo que MAX_MESES. */
    private function filtros(Request $request): array
    {
        $hoy = now()->startOfDay();
        $leer = function ($v) {
            try {
                return $v ? Carbon::parse($v)->startOfDay() : null;
            } catch (\Throwable) {
                return null;
            }
        };

        $hasta = $leer($request->input('hasta')) ?? $hoy->copy();
        if ($hasta->gt($hoy)) {
            $hasta = $hoy->copy();
        }
        $desde = $leer($request->input('desde')) ?? $hasta->copy()->subMonthsNoOverflow(11)->startOfMonth();
        if ($desde->gt($hasta)) {
            [$desde, $hasta] = [$hasta, $desde];
        }
        $minimo = $hasta->copy()->startOfMonth()->subMonthsNoOverflow(self::MAX_MESES - 1);
        if ($desde->lt($minimo)) {
            $desde = $minimo;
        }

        return [
            'desde' => $desde->toDateString(),
            'hasta' => $hasta->toDateString(),
            'establecimiento_id' => $request->input('establecimiento_id') ?: null,
            'alcance' => $this->alcance(),   // campos del usuario (null = todos)
            'tenencia' => array_key_exists((string) $request->input('tenencia'), Ganaderia::TENENCIAS) ? $request->input('tenencia') : null,
        ];
    }

    /** Botones de período rápido (etiqueta => [desde, hasta]). */
    private function atajos(): array
    {
        $hoy = now();

        return [
            'Este mes' => [$hoy->copy()->startOfMonth()->toDateString(), $hoy->toDateString()],
            'Últimos 12 meses' => [$hoy->copy()->subMonthsNoOverflow(11)->startOfMonth()->toDateString(), $hoy->toDateString()],
            'Este año' => [$hoy->copy()->startOfYear()->toDateString(), $hoy->toDateString()],
            'Año anterior' => [$hoy->copy()->subYear()->startOfYear()->toDateString(), $hoy->copy()->subYear()->endOfYear()->toDateString()],
        ];
    }
}

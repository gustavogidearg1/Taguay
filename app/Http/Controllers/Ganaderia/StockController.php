<?php

namespace App\Http\Controllers\Ganaderia;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Ganaderia\Concerns\LimitaPorEstablecimiento;
use App\Models\Categoria;
use App\Support\Ganaderia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Stock de hacienda: existencias a una fecha, por establecimiento, depósito, categoría y tenencia.
 * No hay una tabla de stock: se calcula sumando los movimientos con signo hasta la fecha elegida.
 */
class StockController extends Controller
{
    use LimitaPorEstablecimiento;

    public function index(Request $request)
    {
        $filtros = $this->filtros($request);
        $filas = $this->consulta($filtros)->get();

        $totales = [
            'cabezas' => (int) $filas->sum('cabezas'),
            'kilos' => (float) $filas->sum('kilos'),
            'propias' => (int) $filas->where('tenencia', 'propia')->sum('cabezas'),
            'terceros' => (int) $filas->where('tenencia', 'terceros')->sum('cabezas'),
        ];

        return view('ganaderia.stock', [
            'filas' => $filas,
            'totales' => $totales,
            'filtros' => $filtros,
            'establecimientos' => $this->establecimientosVisibles()->get(),
            'categorias' => Categoria::orderBy('orden')->orderBy('nombre')->get(),
            'tenencias' => Ganaderia::TENENCIAS,
        ]);
    }

    /** Exporta el stock a CSV (se abre en Excel), respetando los filtros. */
    public function exportar(Request $request): StreamedResponse
    {
        $filtros = $this->filtros($request);
        $filas = $this->consulta($filtros)->get();

        return response()->streamDownload(function () use ($filas, $filtros) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // BOM: para que Excel lea bien las tildes
            fputcsv($out, ['Fecha', 'Establecimiento', 'Deposito', 'Superficie_ha', 'Categoria', 'Grupo', 'Tenencia', 'Propietario', 'Cabezas', 'Kilos', 'Kg_por_cabeza', 'Cabezas_por_ha'], ';');

            foreach ($filas as $f) {
                fputcsv($out, [
                    $filtros['fecha'],
                    $f->establecimiento,
                    $f->deposito,
                    $f->superficie_ha !== null ? number_format((float) $f->superficie_ha, 2, ',', '') : '',
                    $f->categoria,
                    $f->grupo,
                    Ganaderia::TENENCIAS[$f->tenencia] ?? $f->tenencia,
                    $f->propietario ?? '',
                    (int) $f->cabezas,
                    number_format((float) $f->kilos, 2, ',', ''),
                    $f->cabezas > 0 ? number_format($f->kilos / $f->cabezas, 1, ',', '') : '',
                    $f->superficie_ha > 0 ? number_format($f->cabezas / $f->superficie_ha, 2, ',', '') : '',
                ], ';');
            }
            fclose($out);
        }, 'stock_hacienda_' . $filtros['fecha'] . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filtros(Request $request): array
    {
        $fecha = $request->input('fecha');
        if (! $fecha || ! strtotime($fecha)) {
            $fecha = now()->toDateString();
        }

        return [
            'fecha' => date('Y-m-d', strtotime($fecha)),
            'establecimiento_id' => $request->input('establecimiento_id'),
            'categoria_id' => $request->input('categoria_id'),
            'tenencia' => array_key_exists((string) $request->input('tenencia'), Ganaderia::TENENCIAS) ? $request->input('tenencia') : null,
        ];
    }

    private function consulta(array $f)
    {
        return $this->limitar(DB::table('hacienda_movimientos as m'), 'm.establecimiento_id')
            ->join('tropas as t', 't.id', '=', 'm.tropa_id')
            ->join('establecimientos as e', 'e.id', '=', 'm.establecimiento_id')
            ->join('depositos as d', 'd.id', '=', 'm.deposito_id')
            ->join('categorias as c', 'c.id', '=', 'm.categoria_id')
            ->leftJoin('organizaciones as o', 'o.id', '=', 't.propietario_id')
            ->whereDate('m.fecha', '<=', $f['fecha'])
            ->when($f['establecimiento_id'], fn ($q, $v) => $q->where('m.establecimiento_id', $v))
            ->when($f['categoria_id'], fn ($q, $v) => $q->where('m.categoria_id', $v))
            ->when($f['tenencia'], fn ($q, $v) => $q->where('t.tenencia', $v))
            ->groupBy('e.id', 'e.nombre', 'd.id', 'd.nombre', 'd.superficie_ha', 'c.id', 'c.nombre', 'c.grupo', 'c.orden', 't.tenencia', 'o.id', 'o.name')
            ->havingRaw('SUM(m.cabezas) <> 0')
            ->orderBy('e.nombre')->orderBy('d.nombre')->orderBy('c.orden')->orderBy('c.nombre')->orderBy('t.tenencia')->orderBy('o.name')
            ->selectRaw('e.nombre as establecimiento, d.nombre as deposito, d.superficie_ha, c.nombre as categoria, c.grupo, t.tenencia, o.name as propietario, SUM(m.cabezas) as cabezas, SUM(m.kilos) as kilos');
    }
}

<?php

namespace App\Http\Controllers\Ganaderia;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Ganaderia\Concerns\LimitaPorEstablecimiento;
use App\Models\Tropa;
use App\Services\Ganaderia\CostoService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Costos: tablero con el costo de cada tropa (con Excel). Los cálculos están en CostoService. */
class CostoController extends Controller
{
    use LimitaPorEstablecimiento;

    public function __construct(private CostoService $costos)
    {
    }

    public function index(Request $request)
    {
        $filas = $this->filas($request);

        return view('ganaderia.costos.index', [
            'filas' => $filas,
            'totales' => $this->totales($filas),
            'establecimientos' => $this->establecimientosVisibles()->whereHas('depositos')->get(),
        ]);
    }

    public function exportar(Request $request): StreamedResponse
    {
        $filas = $this->filas($request);
        $dec = fn ($v, $d = 2) => $v === null ? '' : number_format((float) $v, $d, ',', '');

        return response()->streamDownload(function () use ($filas, $dec) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // BOM: para que Excel lea bien las tildes
            fputcsv($out, ['Tropa', 'Nombre', 'Categoria', 'Establecimiento', 'Tenencia', 'Estado', 'Cabezas', 'Kilos', 'Costo_compra', 'Costo_sanidad', 'Costo_alimentacion', 'Costo_actual', 'Costo_por_cabeza', 'Costo_por_kg_en_pie', 'Kg_producidos', 'Costo_por_kg_producido', 'Kg_alimento', 'Conversion', 'Ventas_importe', 'Ventas_costo', 'Resultado_ventas', 'Compra_sin_precio', 'Entregas_sin_precio', 'Ventas_sin_precio'], ';');

            foreach ($filas as $f) {
                $t = $f['tropa'];
                $i = $f['indicadores'];
                fputcsv($out, [
                    $t->codigo, $t->nombre ?? '', $t->categoria->nombre ?? '', $t->establecimiento->nombre ?? '', $t->tenencia_label ?? $t->tenencia, $t->estado,
                    $i['cabezas'], $dec($i['kilos']), $dec($f['actual']['compra']), $dec($f['actual']['sanidad']), $dec($f['actual']['alimentacion']), $dec($i['costo_actual']),
                    $dec($i['costo_cabeza']), $dec($i['costo_kg_en_pie']), $dec($i['kg_producidos']), $dec($i['costo_kg_producido']), $dec($i['kg_alimento']), $dec($i['conversion']),
                    $dec($i['ventas_importe']), $dec($i['ventas_costo']), $dec($i['resultado']),
                    $f['avisos']['compra_sin_precio'] ? 'Si' : 'No', $f['avisos']['alimento_sin_precio'], $f['avisos']['venta_sin_precio'],
                ], ';');
            }
            fclose($out);
        }, 'costos_tropas_' . now()->toDateString() . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filas(Request $request)
    {
        $tropas = $this->limitar(Tropa::with(['categoria', 'establecimiento', 'deposito']))
            ->when(! $request->boolean('cerradas'), fn ($q) => $q->where('estado', 'activa'))
            ->when($request->input('establecimiento_id'), fn ($q, $v) => $q->where('establecimiento_id', $v))
            ->orderBy('codigo')
            ->get();

        return $this->costos->listado($tropas);
    }

    private function totales($filas): array
    {
        $suma = fn ($campo) => $filas->sum(fn ($f) => data_get($f, $campo) ?? 0);
        $cabezas = $suma('indicadores.cabezas');
        $costo = $suma('indicadores.costo_actual');

        return [
            'cabezas' => $cabezas,
            'compra' => $suma('actual.compra'),
            'sanidad' => $suma('actual.sanidad'),
            'alimentacion' => $suma('actual.alimentacion'),
            'costo_actual' => $costo,
            'costo_cabeza' => $cabezas > 0 ? $costo / $cabezas : null,
            'resultado' => $filas->contains(fn ($f) => $f['indicadores']['resultado'] !== null) ? $suma('indicadores.resultado') : null,
            'sin_precio' => $filas->filter(fn ($f) => $f['avisos']['compra_sin_precio'])->count(),
        ];
    }
}

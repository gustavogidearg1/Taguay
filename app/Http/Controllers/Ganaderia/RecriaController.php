<?php

namespace App\Http\Controllers\Ganaderia;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Ganaderia\Concerns\LimitaPorEstablecimiento;
use App\Models\Categoria;
use App\Models\Tropa;
use App\Services\Ganaderia\RecriaService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Informe de recría: la etapa de recría de cada tropa (entrada, salida, días, GMD, costo).
 * Los cálculos están en RecriaService. Respeta los permisos por establecimiento.
 */
class RecriaController extends Controller
{
    use LimitaPorEstablecimiento;

    public function __construct(private RecriaService $recria)
    {
    }

    public function index(Request $request)
    {
        [$etapas, $categorias] = $this->etapas($request);

        return view('ganaderia.recria.index', [
            'etapas' => $etapas,
            'totales' => $this->recria->totales($etapas),
            'categoriasRecria' => $categorias,
            'categorias' => Categoria::orderBy('orden')->orderBy('nombre')->get(),
            'establecimientos' => $this->establecimientosVisibles()->whereHas('depositos')->get(),
        ]);
    }

    public function exportar(Request $request): StreamedResponse
    {
        [$etapas] = $this->etapas($request);
        $dec = fn ($v, $d = 2) => $v === null ? '' : number_format((float) $v, $d, ',', '');

        return response()->streamDownload(function () use ($etapas, $dec) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // BOM: para que Excel lea bien las tildes
            fputcsv($out, ['Tropa', 'Nombre', 'Categoria_actual', 'Establecimiento', 'Deposito', 'Tenencia', 'Estado_etapa', 'Como_entro', 'Viene_de_tropa',
                'Fecha_entrada', 'Cabezas_entrada', 'Kg_cabeza_entrada', 'Fecha_salida', 'Motivo_salida', 'Cabezas_fin', 'Kg_cabeza_fin', 'Dias',
                'Pesadas', 'Dias_entre_pesadas', 'Kg_ganados_cabeza', 'GMD', 'Kg_producidos', 'Mortandad', 'Mortandad_pct', 'Vendidas', 'Pasaron_a_otra_categoria', 'Separadas_a_otras_tropas',
                'Costo_sanidad', 'Costo_alimentacion', 'Costo_etapa', 'Costo_por_cabeza', 'Costo_por_kg_producido', 'Kg_alimento', 'Conversion', 'Entregas_sin_precio'], ';');

            foreach ($etapas as $e) {
                $t = $e['tropa'];
                fputcsv($out, [
                    $t->codigo, $t->nombre ?? '', $t->categoria->nombre ?? '', $t->establecimiento->nombre ?? '', $t->deposito->nombre ?? '', $t->tenencia_label,
                    $e['en_curso'] ? 'En recria' : 'Terminada', $e['inicio']['como'], $e['inicio']['heredada_de']->codigo ?? '',
                    \Carbon\Carbon::parse($e['inicio']['fecha'])->format('d/m/Y'), $e['cabezas_inicio'], $dec($e['inicio']['peso']),
                    $e['en_curso'] ? '' : \Carbon\Carbon::parse($e['fin']['fecha'])->format('d/m/Y'), $e['fin']['motivo'] ?? '', $e['fin']['cabezas'], $dec($e['fin']['peso']), $e['dias'],
                    $e['pesadas'], $e['dias_pesado'] ?? '', $dec($e['ganancia']), $dec($e['gmd'], 3), $dec($e['kg_producidos']), $e['mortandad'], $dec($e['mortandad_pct']), $e['vendidas'], $e['egresaron'], $e['separaron'],
                    $dec($e['costo_sanidad']), $dec($e['costo_alimentacion']), $dec($e['costo']), $dec($e['costo_cabeza']), $dec($e['costo_kg']), $dec($e['kg_alimento']), $dec($e['conversion']), $e['sin_precio'],
                ], ';');
            }
            fclose($out);
        }, 'recria_' . now()->toDateString() . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Etapas filtradas y las categorías de recría usadas. */
    private function etapas(Request $request): array
    {
        $categorias = collect($request->input('categorias', []))->map(fn ($v) => (int) $v)->filter()->values()->all();
        if (! $categorias) {
            $categorias = $this->recria->categoriasPorDefecto();
        }

        $tropas = $this->limitar(Tropa::with(['categoria', 'establecimiento', 'deposito', 'movimientos.categoria', 'tratamientos', 'alimentaciones']))
            ->when($request->input('establecimiento_id'), fn ($q, $v) => $q->where('establecimiento_id', $v))
            // Solo las que alguna vez tuvieron un renglón en una categoría de recría
            ->whereHas('movimientos', fn ($m) => $m->whereIn('categoria_id', $categorias ?: [0]))
            ->orderBy('codigo')
            ->get();

        $etapas = $this->recria->etapas($tropas, $categorias);

        $estado = $request->input('estado', 'todas');
        if ($estado === 'en_curso') {
            $etapas = $etapas->where('en_curso', true)->values();
        } elseif ($estado === 'terminadas') {
            $etapas = $etapas->where('en_curso', false)->values();
        }

        // Primero las que están en recría, después por fecha de entrada (la más reciente arriba)
        $etapas = $etapas->sortBy([fn ($a, $b) => $b['en_curso'] <=> $a['en_curso'], fn ($a, $b) => strcmp($b['inicio']['fecha'], $a['inicio']['fecha'])])->values();

        return [$etapas, $categorias];
    }
}

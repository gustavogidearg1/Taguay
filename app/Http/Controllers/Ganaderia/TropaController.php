<?php

namespace App\Http\Controllers\Ganaderia;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Ganaderia\Concerns\LimitaPorEstablecimiento;
use App\Models\Categoria;
use App\Models\Tropa;
use App\Services\Ganaderia\CostoService;
use App\Services\Ganaderia\PesoService;
use App\Services\Ganaderia\SanidadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Tropas: listado con su stock actual y ficha con el historial de movimientos, las pesadas, la GMD y la sanidad. */
class TropaController extends Controller
{
    use LimitaPorEstablecimiento;

    public function index(Request $request)
    {
        $estado = in_array($request->input('estado'), ['activa', 'cerrada', 'todas'], true) ? $request->input('estado') : 'activa';
        $buscar = trim((string) $request->input('buscar'));

        // Stock de cada tropa = suma de sus movimientos
        $saldos = DB::table('hacienda_movimientos')
            ->selectRaw('tropa_id, SUM(cabezas) as cabezas, SUM(kilos) as kilos, MAX(fecha) as ultimo_movimiento')
            ->groupBy('tropa_id');

        $tropas = $this->limitar(Tropa::with(['categoria', 'establecimiento', 'deposito', 'propietario']), 'tropas.establecimiento_id')
            ->leftJoinSub($saldos, 's', 's.tropa_id', '=', 'tropas.id')
            ->select('tropas.*', DB::raw('COALESCE(s.cabezas, 0) as cabezas_actuales'), DB::raw('COALESCE(s.kilos, 0) as kilos_actuales'), 's.ultimo_movimiento')
            ->when($estado !== 'todas', fn ($q) => $q->where('tropas.estado', $estado))
            ->when($request->input('establecimiento_id'), fn ($q, $v) => $q->where('tropas.establecimiento_id', $v))
            ->when($request->input('categoria_id'), fn ($q, $v) => $q->where('tropas.categoria_id', $v))
            ->when($buscar !== '', fn ($q) => $q->where(fn ($w) => $w->where('tropas.codigo', 'like', "%{$buscar}%")->orWhere('tropas.nombre', 'like', "%{$buscar}%")))
            ->orderByDesc('tropas.id')
            ->paginate(25)
            ->withQueryString();

        return view('ganaderia.tropas.index', [
            'tropas' => $tropas,
            'estado' => $estado,
            'buscar' => $buscar,
            'establecimientos' => $this->establecimientosVisibles()->get(),
            'categorias' => Categoria::orderBy('orden')->orderBy('nombre')->get(),
        ]);
    }

    public function show(Tropa $tropa, PesoService $peso, SanidadService $sanidad, CostoService $costos)
    {
        $this->autorizarTropa($tropa);
        $tropa->load(['categoria', 'establecimiento', 'deposito', 'propietario', 'creador']);

        $movimientos = $tropa->movimientos()
            ->with(['categoria', 'deposito.establecimiento', 'tropaRelacionada', 'vendedor', 'consignatario', 'cliente', 'causaMortandad', 'user', 'editor', 'pesada'])
            ->orderByDesc('fecha')->orderByDesc('id')
            ->get();

        return view('ganaderia.tropas.show', [
            'tropa' => $tropa,
            'movimientos' => $movimientos,
            'cabezas' => $tropa->cabezas(),
            'kilos' => $tropa->kilos(),
            'promedio' => $tropa->pesoPromedio(),
            'ingresadas' => (int) $movimientos->whereIn('tipo', ['apertura', 'ingreso'])->sum('cabezas'),
            'muertas' => (int) abs($movimientos->where('tipo', 'mortandad')->sum('cabezas')),
            'peso' => $peso->evolucion($tropa),   // pesadas, GMD y proyección
            'tratamientos' => $tratamientos = $sanidad->tratamientosDeLaTropa($tropa),
            'carencia' => $sanidad->carenciaVigente($tropa),
            'costoSanitario' => $sanidad->costo($tratamientos),
            'alimentaciones' => $tropa->alimentaciones()->with(['alimento', 'user', 'editor'])->orderByDesc('fecha')->orderByDesc('id')->get(),
            'costos' => $costos->tropa($tropa),   // compra, sanidad, alimentación, ventas y resultado
        ]);
    }

    /** Solo se editan los datos descriptivos: el stock cambia únicamente con movimientos. */
    public function update(Request $request, Tropa $tropa)
    {
        $this->autorizarTropa($tropa);

        $data = $request->validate([
            'nombre' => ['nullable', 'string', 'max:100'],
            'observacion' => ['nullable', 'string', 'max:2000'],
        ]);

        $tropa->update($data + ['updated_by' => $request->user()->id]);

        return redirect()->route('ganaderia.tropas.show', $tropa)->with('success', 'Tropa actualizada.');
    }
}

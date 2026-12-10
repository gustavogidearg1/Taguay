<?php

namespace App\Http\Controllers\Abm;

use App\Http\Controllers\Controller;
use App\Models\Alimento;
use App\Support\Ganaderia;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** ABM de alimentos (grano, silo, rollos...) con su precio vigente. Solo administrador. */
class AlimentoController extends Controller
{
    public function index()
    {
        return view('ganaderia.abm.alimentos', [
            'alimentos' => Alimento::withCount('alimentaciones')->orderBy('tipo')->orderBy('nombre')->get(),
            'tipos' => Ganaderia::TIPOS_ALIMENTO,
            'unidades' => array_keys(Ganaderia::UNIDADES_ALIMENTO),
        ]);
    }

    public function store(Request $request)
    {
        Alimento::create($this->validar($request));

        return redirect()->route('ganaderia.alimentos.index')->with('success', 'Alimento creado correctamente.');
    }

    public function update(Request $request, Alimento $alimento)
    {
        $alimento->update($this->validar($request, $alimento));

        return redirect()->route('ganaderia.alimentos.index')->with('success', 'Alimento actualizado correctamente.');
    }

    public function destroy(Alimento $alimento)
    {
        if ($alimento->alimentaciones()->exists()) {
            return back()->with('error', 'El alimento ya se usó en entregas: no se puede eliminar. Podés desactivarlo.');
        }

        $alimento->delete();

        return redirect()->route('ganaderia.alimentos.index')->with('success', 'Alimento eliminado.');
    }

    private function validar(Request $request, ?Alimento $alimento = null): array
    {
        $unidades = array_keys(Ganaderia::UNIDADES_ALIMENTO);
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:120', Rule::unique('alimentos', 'nombre')->ignore($alimento?->id)],
            'tipo' => ['required', Rule::in(array_keys(Ganaderia::TIPOS_ALIMENTO))],
            'unidad' => ['required', Rule::in($unidades)],
            'kg_por_unidad' => ['nullable', 'numeric', 'min:0.01', 'max:99999'],
            'precio' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'precio_fecha' => ['nullable', 'date'],
            'observacion' => ['nullable', 'string', 'max:255'],
        ], [
            'nombre.unique' => 'Ya existe un alimento con ese nombre.',
        ]);

        // En kg y tn los kilos por unidad son fijos: no se guardan
        if (Ganaderia::UNIDADES_ALIMENTO[$data['unidad']] !== null) {
            $data['kg_por_unidad'] = null;
        }

        // Si cambió el precio y no se indicó desde cuándo rige, rige desde hoy
        $cambioPrecio = ! $alimento || (string) $alimento->precio !== (string) ($data['precio'] ?? null);
        if (isset($data['precio']) && empty($data['precio_fecha']) && $cambioPrecio) {
            $data['precio_fecha'] = now()->toDateString();
        }
        if (! isset($data['precio'])) {
            $data['precio_fecha'] = null;
        }

        $data['activo'] = $request->boolean('activo');

        return $data;
    }
}

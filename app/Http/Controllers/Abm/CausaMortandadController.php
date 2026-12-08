<?php

namespace App\Http\Controllers\Abm;

use App\Http\Controllers\Controller;
use App\Models\CausaMortandad;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** ABM de causas de mortandad. Solo administrador. */
class CausaMortandadController extends Controller
{
    public function index()
    {
        return view('ganaderia.abm.causas_mortandad', [
            'causas' => CausaMortandad::withCount('movimientos')->orderBy('orden')->orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request)
    {
        CausaMortandad::create($this->validar($request));

        return redirect()->route('ganaderia.causas-mortandad.index')->with('success', 'Causa creada correctamente.');
    }

    public function update(Request $request, CausaMortandad $causa)
    {
        $causa->update($this->validar($request, $causa));

        return redirect()->route('ganaderia.causas-mortandad.index')->with('success', 'Causa actualizada correctamente.');
    }

    public function destroy(CausaMortandad $causa)
    {
        if ($causa->movimientos()->exists()) {
            return back()->with('error', 'La causa ya se usó en registros de mortandad: no se puede eliminar. Podés desactivarla.');
        }

        $causa->delete();

        return redirect()->route('ganaderia.causas-mortandad.index')->with('success', 'Causa eliminada.');
    }

    private function validar(Request $request, ?CausaMortandad $causa = null): array
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:100', Rule::unique('causas_mortandad', 'nombre')->ignore($causa?->id)],
            'orden' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [
            'nombre.unique' => 'Ya existe una causa con ese nombre.',
        ]);

        $data['orden'] = (int) ($data['orden'] ?? 0);
        $data['activo'] = $request->boolean('activo');

        return $data;
    }
}

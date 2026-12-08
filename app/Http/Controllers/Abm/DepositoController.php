<?php

namespace App\Http\Controllers\Abm;

use App\Http\Controllers\Controller;
use App\Models\Deposito;
use App\Models\Establecimiento;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** ABM de depósitos ganaderos (potreros, corrales). Solo administrador. */
class DepositoController extends Controller
{
    public function index()
    {
        $depositos = Deposito::with('establecimiento')->withCount('tropas')
            ->join('establecimientos', 'establecimientos.id', '=', 'depositos.establecimiento_id')
            ->orderBy('establecimientos.nombre')->orderBy('depositos.nombre')
            ->select('depositos.*')
            ->get();

        return view('ganaderia.abm.depositos', [
            'depositos' => $depositos,
            'establecimientos' => Establecimiento::orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request)
    {
        Deposito::create($this->validar($request));

        return redirect()->route('ganaderia.depositos.index')->with('success', 'Depósito creado correctamente.');
    }

    public function update(Request $request, Deposito $deposito)
    {
        $deposito->update($this->validar($request, $deposito));

        return redirect()->route('ganaderia.depositos.index')->with('success', 'Depósito actualizado correctamente.');
    }

    public function destroy(Deposito $deposito)
    {
        if ($deposito->movimientos()->exists() || $deposito->tropas()->exists()) {
            return back()->with('error', 'El depósito tiene movimientos de hacienda: no se puede eliminar. Podés desactivarlo.');
        }

        $deposito->delete();

        return redirect()->route('ganaderia.depositos.index')->with('success', 'Depósito eliminado.');
    }

    private function validar(Request $request, ?Deposito $deposito = null): array
    {
        $data = $request->validate([
            'establecimiento_id' => ['required', 'exists:establecimientos,id'],
            'nombre' => [
                'required', 'string', 'max:100',
                Rule::unique('depositos', 'nombre')
                    ->where('establecimiento_id', $request->input('establecimiento_id'))
                    ->ignore($deposito?->id),
            ],
            'superficie_ha' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'codfinneg' => ['nullable', 'string', 'max:30'],
            'observacion' => ['nullable', 'string', 'max:255'],
        ], [
            'nombre.unique' => 'Ese establecimiento ya tiene un depósito con ese nombre.',
        ]);

        $data['activo'] = $request->boolean('activo');

        return $data;
    }
}

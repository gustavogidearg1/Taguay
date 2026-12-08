<?php

namespace App\Http\Controllers\Abm;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Support\Ganaderia;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** ABM de categorías de hacienda (Novillito, Ternera, Vaca...). Solo administrador. */
class CategoriaController extends Controller
{
    public function index()
    {
        $categorias = Categoria::withCount('tropas')->orderBy('orden')->orderBy('nombre')->get();

        return view('ganaderia.abm.categorias', [
            'categorias' => $categorias,
            'grupos' => Ganaderia::GRUPOS_CATEGORIA,
        ]);
    }

    public function store(Request $request)
    {
        Categoria::create($this->validar($request));

        return redirect()->route('ganaderia.categorias.index')->with('success', 'Categoría creada correctamente.');
    }

    public function update(Request $request, Categoria $categoria)
    {
        $categoria->update($this->validar($request, $categoria));

        return redirect()->route('ganaderia.categorias.index')->with('success', 'Categoría actualizada correctamente.');
    }

    public function destroy(Categoria $categoria)
    {
        // Una categoría en uso no se borra (se perdería el historial): se desactiva
        if ($categoria->tropas()->exists() || $categoria->haciendas()->exists()) {
            return back()->with('error', 'La categoría está en uso: no se puede eliminar. Podés desactivarla para que no aparezca en las cargas.');
        }

        $categoria->delete();

        return redirect()->route('ganaderia.categorias.index')->with('success', 'Categoría eliminada.');
    }

    private function validar(Request $request, ?Categoria $categoria = null): array
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:200', Rule::unique('categorias', 'nombre')->ignore($categoria?->id)],
            'codigo' => ['nullable', 'string', 'max:30'],
            'grupo' => ['nullable', 'string', 'max:60'],
            'orden' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [
            'nombre.unique' => 'Ya existe una categoría con ese nombre.',
        ]);

        $data['orden'] = (int) ($data['orden'] ?? 0);
        $data['activo'] = $request->boolean('activo');

        return $data;
    }
}

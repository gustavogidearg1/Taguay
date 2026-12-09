<?php

namespace App\Http\Controllers\Abm;

use App\Http\Controllers\Controller;
use App\Models\ProductoSanitario;
use App\Support\Ganaderia;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** ABM de productos sanitarios (vacunas, antiparasitarios...). Solo administrador. */
class ProductoSanitarioController extends Controller
{
    public function index()
    {
        return view('ganaderia.abm.productos_sanitarios', [
            'productos' => ProductoSanitario::withCount('tratamientos')->orderBy('tipo')->orderBy('nombre')->get(),
            'tipos' => Ganaderia::TIPOS_PRODUCTO_SANITARIO,
            'unidades' => Ganaderia::UNIDADES_DOSIS,
        ]);
    }

    public function store(Request $request)
    {
        ProductoSanitario::create($this->validar($request));

        return redirect()->route('ganaderia.productos-sanitarios.index')->with('success', 'Producto creado correctamente.');
    }

    public function update(Request $request, ProductoSanitario $producto)
    {
        $producto->update($this->validar($request, $producto));

        return redirect()->route('ganaderia.productos-sanitarios.index')->with('success', 'Producto actualizado correctamente.');
    }

    public function destroy(ProductoSanitario $producto)
    {
        if ($producto->tratamientos()->exists()) {
            return back()->with('error', 'El producto ya se usó en tratamientos: no se puede eliminar. Podés desactivarlo.');
        }

        $producto->delete();

        return redirect()->route('ganaderia.productos-sanitarios.index')->with('success', 'Producto eliminado.');
    }

    private function validar(Request $request, ?ProductoSanitario $producto = null): array
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:120', Rule::unique('productos_sanitarios', 'nombre')->ignore($producto?->id)],
            'principio_activo' => ['nullable', 'string', 'max:150'],
            'tipo' => ['required', Rule::in(array_keys(Ganaderia::TIPOS_PRODUCTO_SANITARIO))],
            'unidad' => ['required', 'string', 'max:20'],
            'dosis_sugerida' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'dias_carencia' => ['nullable', 'integer', 'min:0', 'max:999'],
            'observacion' => ['nullable', 'string', 'max:255'],
        ], [
            'nombre.unique' => 'Ya existe un producto con ese nombre.',
        ]);

        $data['dias_carencia'] = (int) ($data['dias_carencia'] ?? 0);
        $data['activo'] = $request->boolean('activo');

        return $data;
    }
}

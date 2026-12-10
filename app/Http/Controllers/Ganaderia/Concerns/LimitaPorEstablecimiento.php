<?php

namespace App\Http\Controllers\Ganaderia\Concerns;

use App\Models\Establecimiento;
use App\Models\Tropa;

/**
 * Permisos por establecimiento: todo lo que muestran o cargan los controladores de Ganadería
 * pasa por acá. La regla está en User::establecimientosGanaderia() (null = sin restricción).
 *
 * El filtro es explícito, y no un "global scope" de Tropa, porque los cálculos internos necesitan
 * ver todas las tropas: el costo y la carencia se heredan de la tropa de origen, que puede estar
 * en otro campo, y el código siguiente (T-0015...) se arma mirando todas.
 */
trait LimitaPorEstablecimiento
{
    /** Ids de los establecimientos del usuario, o null si ve todos. */
    protected function alcance(): ?array
    {
        return auth()->user()->establecimientosGanaderia();
    }

    /** Limita una consulta (Eloquent o DB::table) a los establecimientos del usuario. */
    protected function limitar($consulta, string $columna = 'establecimiento_id')
    {
        $alcance = $this->alcance();

        return $alcance === null ? $consulta : $consulta->whereIn($columna, $alcance);
    }

    /** Limita una consulta de algo que pertenece a una tropa (tratamientos, entregas de alimento). */
    protected function limitarPorTropa($consulta)
    {
        $alcance = $this->alcance();

        return $alcance === null
            ? $consulta
            : $consulta->whereHas('tropa', fn ($t) => $t->whereIn('establecimiento_id', $alcance));
    }

    /** Establecimientos que el usuario puede elegir en los filtros y formularios. */
    protected function establecimientosVisibles()
    {
        return $this->limitar(Establecimiento::query(), 'id')->orderBy('nombre');
    }

    protected function puedeVerTropa(Tropa $tropa): bool
    {
        return auth()->user()->puedeVerEstablecimiento($tropa->establecimiento_id);
    }

    /** Corta con 403 si la tropa está en un campo que el usuario no tiene asignado. */
    protected function autorizarTropa(Tropa $tropa): void
    {
        abort_unless($this->puedeVerTropa($tropa), 403, 'Esta tropa está en un establecimiento que no tenés asignado.');
    }
}

{{--
    Buscador de organizaciones (hay miles: se busca escribiendo).
    Variables: $campo (name del input oculto), $etiqueta, $ayuda, $obligatorio (bool, opcional),
    $valor (id ya elegido, opcional: al corregir un registro).
    El comportamiento está en ganaderia._buscar_organizacion_script.
--}}
@php
    $idActual = old($campo, $valor ?? null);
    $nombreActual = $idActual ? optional(\App\Models\Organizacion::find($idActual))->name : '';
@endphp
<div class="org-buscador" data-org-buscador>
    <label class="form-label fw-semibold">{{ $etiqueta }} @if (! empty($obligatorio)) <span class="text-danger">*</span> @endif</label>
    <div class="position-relative">
        <input type="text" class="form-control form-control-lg @error($campo) is-invalid @enderror" data-org-texto
               value="{{ $nombreActual }}" placeholder="Escribí el nombre o el código…" autocomplete="off">
        <input type="hidden" name="{{ $campo }}" value="{{ $idActual }}" data-org-id>
        <button type="button" class="org-limpiar" data-org-limpiar title="Quitar" hidden><i class="fa-solid fa-xmark"></i></button>
        <div class="list-group org-resultados shadow" data-org-resultados hidden></div>
    </div>
    @error($campo) <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
    <div class="form-text">{{ $ayuda }}</div>
</div>

{{--
    Parcial compartido por users/create y users/edit.
    Variables: $roles, $rolesDescripcion, $reportes, $establecimientos,
               $selectedRoles, $selectedReportes, $selectedEstablecimientos
--}}

{{-- ROLES (varios por usuario) --}}
<div class="mb-4">
    <label class="form-label fw-semibold mb-1">Roles</label>
    <div class="form-text mt-0 mb-2">Definen qué puede operar el usuario. Puede tener más de uno.</div>

    <div class="row g-2">
        @foreach ($roles as $clave => $label)
            <div class="col-12 col-md-6">
                <label class="acceso-opcion d-flex gap-2 p-2 border rounded-3 h-100" for="rol_{{ $clave }}">
                    <input class="form-check-input mt-1 flex-shrink-0" type="checkbox" name="roles[]"
                        id="rol_{{ $clave }}" value="{{ $clave }}"
                        @checked(in_array($clave, $selectedRoles, true))>
                    <span>
                        <span class="fw-semibold d-block">{{ $label }}</span>
                        <span class="small text-muted">{{ $rolesDescripcion[$clave] ?? '' }}</span>
                    </span>
                </label>
            </div>
        @endforeach
    </div>
    @error('roles') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
    @error('roles.*') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
</div>

{{-- REPORTES DEL HOME --}}
<div class="mb-4">
    <label class="form-label fw-semibold mb-1">Reportes en el Home</label>
    <div class="form-text mt-0 mb-2">
        Tarjetas que el usuario ve en la pantalla de inicio. El Administrador ve todos sin necesidad de tildarlos.
    </div>

    <div class="row g-2">
        @foreach ($reportes as $clave => $reporte)
            <div class="col-12 col-md-4">
                <label class="acceso-opcion d-flex gap-2 p-2 border rounded-3 h-100" for="rep_{{ $clave }}">
                    <input class="form-check-input mt-1 flex-shrink-0" type="checkbox" name="reportes[]"
                        id="rep_{{ $clave }}" value="{{ $clave }}"
                        @checked(in_array($clave, $selectedReportes, true))>
                    <span>
                        <span class="fw-semibold d-block">{{ $reporte['label'] }}</span>
                        <span class="small text-muted">{{ $reporte['detalle'] }}</span>
                    </span>
                </label>
            </div>
        @endforeach
    </div>
    @error('reportes.*') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
</div>

{{-- ESTABLECIMIENTOS (limitan Ganadería) --}}
<div class="mb-4">
    <label class="form-label fw-semibold mb-1">Establecimientos en Ganadería</label>
    <div class="form-text mt-0 mb-2">
        Si tildás alguno, el usuario solo ve y carga la hacienda de esos campos, también en el Tablero de hacienda.
        <strong>Sin ninguno tildado ve todos.</strong> Al Administrador no lo limita.
    </div>

    <div class="row g-2">
        @foreach ($establecimientos as $e)
            <div class="col-6 col-md-4 col-lg-3">
                <label class="acceso-opcion d-flex gap-2 p-2 border rounded-3 h-100" for="est_{{ $e->id }}">
                    <input class="form-check-input mt-1 flex-shrink-0 est-check" type="checkbox" name="establecimientos[]"
                        id="est_{{ $e->id }}" value="{{ $e->id }}"
                        @checked(in_array((string) $e->id, array_map('strval', $selectedEstablecimientos), true))>
                    <span class="text-break">{{ str_replace('_', ' ', $e->nombre) }}</span>
                </label>
            </div>
        @endforeach
    </div>
    <div class="small mt-2" id="estResumen" aria-live="polite"></div>
    @error('establecimientos.*') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
</div>

<script>
    // Dice en palabras qué va a ver el usuario, porque "ninguno tildado" significa "todos"
    (function () {
        const checks = document.querySelectorAll('.est-check');
        const admin = document.getElementById('rol_admin');
        const resumen = document.getElementById('estResumen');
        const actualizar = function () {
            const n = Array.from(checks).filter(c => c.checked).length;
            resumen.textContent = admin && admin.checked ? 'Es Administrador: ve todos los establecimientos.'
                : n === 0 ? 'Ve todos los establecimientos.'
                : 'Limitado a ' + n + (n === 1 ? ' establecimiento.' : ' establecimientos.');
        };
        checks.forEach(c => c.addEventListener('change', actualizar));
        if (admin) admin.addEventListener('change', actualizar);
        actualizar();
    })();
</script>

@once
    <style>
        .acceso-opcion { cursor: pointer; transition: border-color .15s, background-color .15s; }
        .acceso-opcion:hover { border-color: #198754 !important; }
        .acceso-opcion:has(input:checked) { border-color: #198754 !important; background-color: #e9f5ee; }
        .acceso-opcion .form-check-input:checked { background-color: #198754; border-color: #198754; }
    </style>
@endonce

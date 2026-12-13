{{--
    Comportamiento del buscador de organizaciones (ver ganaderia._buscar_organizacion).
    Se incluye una vez por página, al final. Lo usan la carga de movimientos y la corrección de tratamientos.
--}}
<style>
    .org-buscador .org-resultados { position: absolute; z-index: 20; left: 0; right: 0; top: 100%; max-height: 260px; overflow-y: auto; }
    .org-buscador .org-limpiar { position: absolute; right: 10px; top: 50%; transform: translateY(-50%); border: 0; background: transparent; color: #6c757d; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // ---------- Buscador de organizaciones ----------
    const urlBuscar = @json(route('ganaderia.organizaciones.buscar'));
    document.querySelectorAll('[data-org-buscador]').forEach(function (caja) {
        const texto = caja.querySelector('[data-org-texto]');
        const oculto = caja.querySelector('[data-org-id]');
        const lista = caja.querySelector('[data-org-resultados]');
        const limpiar = caja.querySelector('[data-org-limpiar]');
        let espera = null;

        const elegir = function (id, nombre) {
            oculto.value = id; texto.value = nombre; lista.hidden = true; limpiar.hidden = !id;
        };
        limpiar.hidden = !oculto.value;

        texto.addEventListener('input', function () {
            oculto.value = '';            // si cambia el texto, hay que volver a elegir de la lista
            limpiar.hidden = true;
            clearTimeout(espera);
            const q = texto.value.trim();
            if (q.length < 2) { lista.hidden = true; return; }

            espera = setTimeout(async function () {
                const r = await fetch(urlBuscar + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } });
                const datos = r.ok ? await r.json() : [];
                lista.innerHTML = '';
                if (!datos.length) {
                    lista.innerHTML = '<div class="list-group-item text-muted small">Sin resultados</div>';
                } else {
                    datos.forEach(function (o) {
                        const b = document.createElement('button');
                        b.type = 'button';
                        b.className = 'list-group-item list-group-item-action';
                        b.textContent = o.name;
                        b.addEventListener('click', () => elegir(o.id, o.name));
                        lista.appendChild(b);
                    });
                }
                lista.hidden = false;
            }, 250);
        });

        limpiar.addEventListener('click', () => { elegir('', ''); texto.focus(); });
        document.addEventListener('click', e => { if (!caja.contains(e.target)) lista.hidden = true; });
        // Texto escrito pero sin elegir de la lista: se limpia para no confundir
        texto.addEventListener('blur', () => setTimeout(() => { if (!oculto.value) texto.value = ''; }, 400));
    });

});
</script>

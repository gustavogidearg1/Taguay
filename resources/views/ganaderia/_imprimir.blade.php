{{--
    Botón "Imprimir" para las pantallas de detalle (show) de Ganadería.
    Se incluye junto a los botones del encabezado: @include('ganaderia._imprimir')
    Al imprimir se ocultan el menú, los botones y los formularios; las columnas
    mantienen su distribución de escritorio y al final va la fecha y quién imprimió.
    Para ocultar algo más en el papel, agregarle la clase "d-print-none".
--}}
<button type="button" class="btn btn-outline-secondary btn-mat" onclick="window.print()" title="Imprimir o guardar como PDF">
    <i class="fa-solid fa-print me-1"></i> Imprimir
</button>

@once
    <div class="pie-impresion">
        Taguay · Ganadería — Impreso el {{ now()->format('d/m/Y H:i') }} por {{ auth()->user()->name ?? '' }}
    </div>

    <style>
        .pie-impresion { display: none; }

        @media print {
            @page { size: A4; margin: 12mm 10mm 16mm; }

            /* Fuera del papel: menú, botones, formularios y avisos flotantes */
            nav, .navbar, footer, .btn, form, .alert-dismissible, .d-print-none { display: none !important; }

            body, .page-wrap { background: #fff !important; }
            .page-wrap { padding: 0 !important; max-width: none !important; }

            /* Tarjetas sin sombra. Pueden seguir en la hoja siguiente (si no, quedan hojas
               medio vacías), pero el título no se separa de su contenido y no se cortan
               los recuadros chicos, las filas ni las líneas del historial */
            .card, .mat-card { box-shadow: none !important; border: 1px solid #dee2e6 !important; }
            .card-header { background: #fff !important; break-after: avoid; }
            tr, .alert, .trat-kpi, .mov-kpi, .trat-caja, .ali-caja, [class*="kpi"], .kv, .linea-tiempo .evento, svg { break-inside: avoid; }

            /* Imprimir los colores de fondo (recuadros de carencia, fila resaltada) */
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }

            /* El A4 es más angosto que el "md" de Bootstrap: se mantienen las columnas de escritorio */
            .col-md-3, .col-lg-3 { flex: 0 0 auto; width: 25%; }
            .col-md-4, .col-lg-4 { flex: 0 0 auto; width: 33.333%; }
            .col-md-6, .col-lg-6 { flex: 0 0 auto; width: 50%; }
            .col-md-8, .col-lg-8 { flex: 0 0 auto; width: 66.666%; }
            .col-md-9, .col-lg-9 { flex: 0 0 auto; width: 75%; }
            svg { max-width: 100% !important; }
            .table-responsive { overflow: visible !important; }
            /* Listados con versión de celular: en el papel va la tabla de escritorio */
            .d-none.d-md-block { display: block !important; }
            .d-md-none { display: none !important; }
            .table { font-size: 9.5pt; }

            /* Los enlaces se imprimen como texto normal */
            a { color: inherit !important; text-decoration: none !important; }

            .pie-impresion {
                display: block; margin-top: 6mm; padding-top: 2mm; border-top: 1px solid #dee2e6;
                font-size: 9pt; color: #6c757d; text-align: right;
            }
        }
    </style>
    <script>
        // El pie se mueve al final de la página para que salga una vez, debajo de todo
        document.addEventListener('DOMContentLoaded', function () {
            var pie = document.querySelector('.pie-impresion');
            var destino = document.querySelector('.page-wrap') || document.body;
            if (pie && destino) destino.appendChild(pie);
        });
    </script>
@endonce

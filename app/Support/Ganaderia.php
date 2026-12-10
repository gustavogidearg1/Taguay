<?php

namespace App\Support;

/**
 * Definiciones centrales del módulo de Ganadería (tipos de movimiento, tenencia, etc.).
 * Para agregar un tipo de salida, un origen de ingreso o un grupo de categoría, se toca solo acá.
 */
class Ganaderia
{
    /** Tipos de movimiento del "libro" de hacienda (clave => etiqueta). */
    public const TIPOS = [
        'apertura'         => 'Apertura (saldo inicial)',
        'ingreso'          => 'Ingreso',
        'mortandad'        => 'Mortandad',
        'salida'           => 'Salida / Venta',
        'ajuste'           => 'Ajuste',
        'traslado'         => 'Traslado entre depósitos',
        'division'         => 'División de tropa',
        'cambio_categoria' => 'Cambio de categoría',
        'pesada'           => 'Pesada',
    ];

    /** Ícono (Font Awesome) y color (Bootstrap) de cada tipo, para listados e historial. */
    public const TIPOS_ESTILO = [
        'apertura'         => ['fa-flag-checkered', 'secondary'],
        'ingreso'          => ['fa-arrow-right-to-bracket', 'success'],
        'mortandad'        => ['fa-skull', 'danger'],
        'salida'           => ['fa-truck-arrow-right', 'primary'],
        'ajuste'           => ['fa-sliders', 'warning'],
        'traslado'         => ['fa-right-left', 'info'],
        'division'         => ['fa-code-branch', 'info'],
        'cambio_categoria' => ['fa-tags', 'info'],
        'pesada'           => ['fa-weight-scale', 'dark'],
    ];

    /** Movimientos que el usuario carga desde "Cargar movimiento". */
    public const TIPOS_CARGA = [
        'ingreso'          => ['label' => 'Ingreso',             'ayuda' => 'Entra hacienda: compra, hotelería o nacimiento. Crea una tropa nueva.'],
        'traslado'         => ['label' => 'Traslado',            'ayuda' => 'La tropa (o una parte) cambia de depósito. No cambia el stock total.'],
        'alimentacion'     => ['label' => 'Alimentación',        'ayuda' => 'Entrega de alimento a una tropa: grano, silo, rollos, balanceado... No cambia el stock; suma al costo de la tropa.'],
        'sanidad'          => ['label' => 'Sanidad',             'ayuda' => 'Vacunación, desparasitación o tratamiento. No cambia el stock; si el producto tiene carencia, la tropa queda marcada.'],
        'pesada'           => ['label' => 'Pesada',              'ayuda' => 'Se pesó la tropa o una muestra. Actualiza su peso y permite calcular la ganancia diaria (GMD).'],
        'mortandad'        => ['label' => 'Mortandad',           'ayuda' => 'Muerte de animales. Resta del stock.'],
        'salida'           => ['label' => 'Salida / Venta',      'ayuda' => 'Sale hacienda: venta, devolución de hotelería o consumo. Resta del stock.'],
        'cambio_categoria' => ['label' => 'Cambio de categoría', 'ayuda' => 'La tropa (o una parte) pasa a otra categoría. No cambia el stock total.'],
        'ajuste'           => ['label' => 'Ajuste',              'ayuda' => 'Corrige una diferencia de conteo o de kilos. Siempre con el motivo.'],
    ];

    /** De dónde viene la hacienda que ingresa. */
    public const ORIGENES_INGRESO = [
        'compra'     => 'Compra',
        'hoteleria'  => 'Recepción de hotelería (hacienda de terceros)',
        'nacimiento' => 'Nacimiento',
    ];

    /** Por qué sale la hacienda. */
    public const TIPOS_SALIDA = [
        'venta_frigorifico'    => 'Venta a frigorífico',
        'venta_consignatario'  => 'Venta a consignatario',
        'devolucion_hoteleria' => 'Devolución de hotelería',
        'consumo_propio'       => 'Consumo propio',
    ];

    /** Tipos de pesada real. */
    public const TIPOS_PESADA = [
        'control' => 'Pesada de control',
        'carga'   => 'Pesada de carga (salida)',
    ];

    /** Tipos de intervención sanitaria. */
    public const TIPOS_TRATAMIENTO = [
        'vacunacion'      => 'Vacunación',
        'desparasitacion' => 'Desparasitación',
        'curativo'        => 'Tratamiento curativo',
        'preventivo'      => 'Tratamiento preventivo',
        'control'         => 'Control sanitario',
        'otro'            => 'Otro',
    ];

    /** Tipos de producto veterinario. */
    public const TIPOS_PRODUCTO_SANITARIO = [
        'vacuna'          => 'Vacuna',
        'antiparasitario' => 'Antiparasitario',
        'antibiotico'     => 'Antibiótico',
        'antiinflamatorio' => 'Antiinflamatorio',
        'vitaminas'       => 'Vitaminas y minerales',
        'otro'            => 'Otro',
    ];

    /** Vías de aplicación. */
    public const VIAS_APLICACION = [
        'subcutanea'    => 'Subcutánea',
        'intramuscular' => 'Intramuscular',
        'oral'          => 'Oral',
        'pour_on'       => 'Pour-on (sobre el lomo)',
        'intravenosa'   => 'Intravenosa',
        'otra'          => 'Otra',
    ];

    /** Unidades de dosis sugeridas para los productos. */
    public const UNIDADES_DOSIS = ['ml', 'cc', 'g', 'mg', 'dosis', 'comprimido'];

    /** Salidas que terminan en faena: en estas se controla la carencia. */
    public const SALIDAS_CON_CARENCIA = ['venta_frigorifico', 'consumo_propio'];

    /** Alertas: con cuántos días de anticipación se avisa una próxima aplicación. */
    public const ALERTA_DIAS_ANTICIPACION = 7;

    /** Alertas de mortandad: período que se mira y umbrales (% de la tropa y mínimo de cabezas). */
    public const ALERTA_MORTANDAD_DIAS = 30;
    public const ALERTA_MORTANDAD_PCT = 1.0;
    public const ALERTA_MORTANDAD_MIN = 2;

    /** Alerta de causa repetida: misma causa, mismo establecimiento, N veces en el período. */
    public const ALERTA_CAUSA_REPETIDA = 3;

    /** Tipos de alimento. */
    public const TIPOS_ALIMENTO = [
        'grano'       => 'Grano (maíz, sorgo...)',
        'silo'        => 'Silo',
        'rollo'       => 'Rollo o fardo',
        'balanceado'  => 'Balanceado',
        'nucleo'      => 'Núcleo, sales o minerales',
        'subproducto' => 'Subproducto (burlanda, expeller...)',
        'otro'        => 'Otro',
    ];

    /** Unidades en que se entrega el alimento. Kg y tn se pasan solas a kilos; el resto necesita "kg por unidad". */
    public const UNIDADES_ALIMENTO = ['kg' => 1, 'tn' => 1000, 'rollo' => null, 'fardo' => null, 'bolsa' => null];

    /** Ingresos y salidas en los que se carga precio (compra y venta). */
    public const INGRESOS_CON_PRECIO = ['compra'];
    public const SALIDAS_CON_PRECIO = ['venta_frigorifico', 'venta_consignatario'];

    /** Rubros del costo de una tropa. */
    public const RUBROS_COSTO = [
        'compra'       => 'Compra de la hacienda',
        'sanidad'      => 'Sanidad',
        'alimentacion' => 'Alimentación',
    ];

    /** De quién es la hacienda. */
    public const TENENCIAS = [
        'propia'   => 'Propia',
        'terceros' => 'De terceros (hotelería)',
    ];

    /** Grupos sugeridos para las categorías (se puede escribir otro). */
    public const GRUPOS_CATEGORIA = ['Terneros/as', 'Novillitos', 'Novillos', 'Vaquillonas', 'Vacas', 'Toros'];

    public const DOCUMENTOS = ['Remito', 'DTE', 'Guía', 'Factura', 'Otro'];

    public const ORIGENES_CARGA = [
        'campo'          => 'Campo',
        'administracion' => 'Administración',
        'importacion'    => 'Importación',
    ];
}

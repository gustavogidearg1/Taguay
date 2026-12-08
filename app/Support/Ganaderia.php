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

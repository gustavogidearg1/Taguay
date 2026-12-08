# Ganadería — Propuesta técnica de la Etapa 1 (Tropas y stock)

> **Estado: IMPLEMENTADA el 08/12/2026 en la base local** (pendiente de subir al hosting).
> Decisiones confirmadas por el usuario: depósitos en tabla propia; tenencia Propia / De terceros (hotelería); se mantienen las 4 categorías previas y se agregan las 7 de Finnegans, con ABM completo; apertura con fecha del día (una tropa por renglón de existencias); tipos de salida: venta a frigorífico, venta a consignatario, devolución de hotelería y consumo propio; causas de mortandad en tabla con ABM.
>
> Diferencias con lo propuesto: el depósito no se vincula a un lote agrícola (no hizo falta); se agregó el movimiento **Cambio de categoría**; cuando una salida informa kilos reales se registra antes un **ajuste de peso** automático, para que una tropa nunca quede con kilos sueltos y sin cabezas.
>
> Manual de uso: `docs/manual/06-ganaderia-tropas-y-stock.md`.
> Base: `contexto-para-claude-code-appganaderia.md` (diseño funcional), el Excel `Ganaderia.xlsx` (exportación de Finnegans) y el sistema actual.

## 1. Qué deja funcionando la Etapa 1

Saber, en cualquier momento, **cuánta hacienda hay, de qué categoría, dónde está, de quién es y cuánto pesa**, con el historial de cómo se llegó a ese número.

- Cargar desde el celular: **Ingreso**, **Movimiento**, **Mortandad**, **Salida / Venta** y **Ajuste**.
- **Ficha de cada tropa** con su historial.
- **Stock de hacienda** por establecimiento, depósito, categoría y tenencia, a cualquier fecha, con exportación a Excel.
- Catálogos con ABM completo: **Categorías** y **Depósitos**.
- **Apertura**: carga del stock actual desde el Excel de Finnegans.

Queda para etapas siguientes: pesadas y GMD (2), sanidad y alertas (3), alimentación y costos (4), tablero de Dirección (5), permisos por establecimiento.

## 2. Lo que enseña el Excel de Finnegans

La hoja `TaguayExistenciaHacienda` tiene **15 filas: 2.366 cabezas y 533.420 kg**. Cada columna de Finnegans tiene su equivalente:

| Finnegans | Ejemplos | En Taguay |
|---|---|---|
| `LUGAR` | El_Trebol, La_Tapera, Santa_Ana, La_Adela_S | **Establecimiento** (ya existen los 4) |
| `DEPOSITO` + `SUPERFICIE` | Lote Ganadero LT (550 ha), Lote_1S_GAN (80 ha) | **Depósito** (tabla nueva) |
| `PRODUCTO` + `PRODUCTOCODIGO` | Ternera (TRNASREC), Novillito (NTOS), Ternero Recria (TOREC) | **Categoría** (se amplía) |
| `CUENTA` | Terneros/as, Novillitos, Novillos, Vaquillonas | **Grupo** de la categoría |
| `ORGANIZACION` | Aseguinolaza, Battaglia, o vacío | **Propietario**: vacío = propia de Taguay; con nombre = de un tercero |
| `PARTIDA` + `PARTIDA_ALTA` | Tropa 2 (03-07-2025) | **Tropa** |
| `CANTIDAD1` / `CANTIDAD2` | 195 cabezas / 35.066 kg | Cabezas y kilos |
| `COTIZACION`, `IMPORTE` | 5.700 $/kg | Valorización (etapa de costos) |

La hoja `TaguayIngresosEgreso` muestra los tipos de documento que usa hoy Finnegans: **Saldo Inicial**, **Recepción Hotelería** (`REC-HOT`) y **Muerte Hacienda** (`HAC-MUE`), cada uno con su número de comprobante.

**Datos para revisar antes de la apertura:**
- 2 filas con **0 cabezas** y kilos residuales (Ternero en Lote_1S_GAN; Vaquillonas Feedlot en La_Tapera): no se cargan.
- **Novillito en Lote_1S_GAN: 41 cabezas con −3.838 kg** (kilos negativos). Hay que definir el peso real.

## 3. Qué se reutiliza y qué es nuevo

| Concepto | Decisión | Detalle |
|---|---|---|
| **Establecimiento** | Reutilizar | Se agrega `codfinneg` (el `LUGARID` de Finnegans) para poder cruzar. |
| **Categoría** | Reutilizar y ampliar | Se agregan `codigo` (código de producto de Finnegans), `grupo`, `orden` y `activo`. ABM completo. |
| **Organización** | Reutilizar | Vendedor, consignatario, cliente, transportista y propietario salen de acá. Las dos del Excel ya existen (se cruzan por nombre). |
| **Producto** | **No** se usa para categorías | La tabla `productos` es de insumos (herbicidas, semillas…) con stock y unidad. Mezclar animales ahí complica las dos cosas. La categoría guarda el código de producto de Finnegans, que es lo que hace falta para cruzar. |
| **Lote** | **No** se usa como ubicación ganadera | Los lotes del sistema están atados a una **campaña** agrícola (un lote es "nombre + campaña + establecimiento"). Un potrero ganadero es permanente. Por eso se crea **Depósito**, que opcionalmente puede apuntar a un lote. *Esto cambia la decisión del relevamiento ("Lote es la unidad física").* |
| **Depósito** | **Nuevo** | `establecimiento`, `nombre`, `superficie_ha`, `codfinneg`, `activo`. ABM completo. |
| **Tropa** | **Nuevo** | Ver punto 4. |
| **Movimientos de hacienda** | **Nuevo** | Ver punto 5. |
| **Hacienda** (actual) | Se conserva como historial | El formulario "Nueva Hacienda" pasa a ser el evento **Ingreso**: mismos datos, mismo mail a logística, y además crea la tropa y suma stock. |
| **Empresa** | Por ahora, no hace falta tabla | Todo el Excel es de "Taguay S.A". Si en el futuro hay más de una empresa, se agrega. |

## 4. Tropa

Es el grupo de animales que se maneja junto.

| Campo | Para qué |
|---|---|
| `codigo` | Automático y corto: **T-0001**, T-0002… No se escribe. |
| `nombre` | Opcional, para reconocerla: "Novillos feedlot julio". |
| `categoria_id` | Novillito, Ternera, etc. |
| `tenencia` | **Propia** (Taguay) o **De terceros** (hotelería). |
| `propietario_id` | La organización dueña, cuando es de terceros. |
| `establecimiento_id`, `deposito_id` | Dónde está hoy. Se actualiza solo con cada movimiento. |
| `fecha_alta`, `origen` | Cuándo y cómo nació: apertura, compra, nacimiento, hotelería, división o unificación. |
| `estado` | Activa o cerrada (cuando queda en 0 cabezas). |
| `partida_finnegans` | Para cruzar con la "Partida" de Finnegans. |

**Las cabezas y los kilos no se guardan en la tropa: se calculan** sumando sus movimientos.

## 5. Movimientos de hacienda (el "libro")

Una sola tabla donde **cada renglón es un movimiento con signo** en un depósito:

| Evento | Cabezas | Efecto |
|---|---|---|
| Apertura (saldo inicial) | + | Carga el stock existente |
| Ingreso por compra / hotelería / nacimiento | + | Suma stock |
| Mortandad | − | Resta stock, con causa |
| Salida / Venta | − | Resta stock, con cliente y documento |
| Ajuste | + o − | Corrección, siempre con motivo |
| Movimiento entre depósitos | − en el origen, + en el destino | **No** cambia el stock total |
| División / Unificación | − en la tropa origen, + en la nueva | **No** cambia el stock total |

Cada renglón guarda: tropa, tipo, **fecha del hecho**, cabezas y kilos con signo, establecimiento y depósito, y según el tipo: vendedor, consignatario, cliente, transportista, patente, tipo y número de documento, causa, observaciones. Además, el "sobre" de trazabilidad del relevamiento: **fecha de carga**, **quién cargó**, **quién modificó** y **origen de la carga** (campo, administración, importación).

**Por qué así:**
- El stock a cualquier fecha es una **suma**, no un número que alguien pisó.
- Los movimientos y divisiones son dos renglones enlazados: nunca se pierde de dónde vino cada animal.
- Es el mismo modelo que usa Finnegans (movimientos + saldo), así que se puede comparar.

**Regla de división** (del relevamiento): al mover parte de una tropa se usa su **peso promedio vigente**. Tropa de 40 cabezas y 12.000 kg: al mover 15 salen 4.500 kg y quedan 25 con 7.500 kg.

## 6. Pantallas

| Pantalla | Dónde | Quién |
|---|---|---|
| **Cargar movimiento** (celular, rápida) | Botón destacado en el menú Ganadería | Rol Ganadero |
| **Stock de hacienda** | Ganadería → Stock | Rol Ganadero |
| **Tropas** (listado y ficha con historial) | Ganadería → Tropas | Rol Ganadero |
| **Movimientos** (listado con filtros) | Ganadería → Movimientos | Rol Ganadero |
| **Categorías** (ABM) | ABM → Ganadería | Administrador |
| **Depósitos** (ABM) | ABM → Ganadería | Administrador |

Criterios de las pantallas, como en Avance de Campo:
- Pocos datos obligatorios; el resto, opcional.
- Listas para elegir, no texto libre, así los datos sirven para analizar.
- **Cada campo con una ayuda corta** debajo que explica cómo usarlo.
- Eliminar movimientos: solo el Administrador.

## 7. Apertura con el Excel

Un script que lee `TaguayExistenciaHacienda` y crea **una tropa por cada fila con cabezas** (13 tropas, 2.366 cabezas), con un movimiento de **Apertura**:
- categoría por código de producto, depósito por nombre, establecimiento por `LUGAR`;
- tenencia **De terceros** cuando la fila trae organización (Aseguinolaza, Battaglia); **Propia** si no;
- la "Partida" de Finnegans queda guardada en la tropa.

Se prueba primero en la base local y se entrega el script SQL para el hosting.

## 8. Base de datos (resumen)

| Tabla | Cambio |
|---|---|
| `categorias` | + `codigo`, `grupo`, `orden`, `activo` |
| `establecimientos` | + `codfinneg` |
| `depositos` | nueva |
| `tropas` | nueva |
| `hacienda_movimientos` | nueva |
| `haciendas` | sin cambios (historial) |

Todo con su migración y su script SQL equivalente para phpMyAdmin.

## 9. Lo que hay que confirmar antes de programar

1. **Depósitos en tabla propia** (y no los lotes agrícolas), con vínculo opcional a un lote.
2. **Tenencia "Propia" / "De terceros (hotelería)"**: ¿es correcto que Aseguinolaza y Battaglia son dueños de hacienda que Taguay tiene en hotelería?
3. **Categorías:** ¿partimos de las 7 de Finnegans (Ternera, Ternero, Novillito, Novillos Feedlot c/TR, Vaquillonas Feedlot c/TR, Ternera Recria, Ternero Recria) y sumamos las que falten (vacas, toros…)? ¿Qué hacemos con las 4 actuales (Novillo, Terneras, Terneros, Vaquillonas)?
4. **Apertura:** ¿una tropa por fila del Excel? ¿Con qué fecha de apertura? ¿Qué peso lleva la fila de Novillito con kilos negativos?
5. **Tipos de salida:** ¿alcanza con *Venta a frigorífico*, *Venta a consignatario*, *Devolución de hotelería* y *Consumo propio*?
6. **Causas de mortandad:** ¿lista fija para elegir (con "Otra" + observación) o texto libre?

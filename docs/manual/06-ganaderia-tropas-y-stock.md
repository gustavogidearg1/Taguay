# Ganadería: tropas, movimientos y stock

El módulo de Ganadería permite saber, en cualquier momento, **cuánta hacienda hay, de qué categoría, dónde está, de quién es y cuánto pesa**, con el historial de cómo se llegó a ese número.

**Quién lo usa:** usuarios con rol **Ganadero** y el **Administrador**. Un usuario puede estar limitado a algunos establecimientos: en ese caso solo ve y carga la hacienda de esos campos (ver el capítulo 01, punto 8).

## 1. Tres conceptos

| Concepto | Qué es |
|---|---|
| **Tropa** | Un grupo de animales que se maneja junto. Tiene un código automático (**T-0001**) y, si se quiere, un nombre. No hay seguimiento animal por animal. |
| **Depósito** | El potrero, corral o lote donde está la hacienda. Pertenece a un establecimiento y es permanente. |
| **Movimiento** | Todo lo que le pasa a una tropa: ingreso, traslado, mortandad, salida, cambio de categoría o ajuste. |

**La regla más importante:** las cabezas y los kilos **nunca se editan a mano**. Cambian únicamente cargando movimientos. Así siempre se puede explicar por qué hay la cantidad que hay.

## 2. El menú

**Ganadería →**

| Opción | Para qué |
|---|---|
| **Cargar movimiento** | Registrar lo que pasó. Está pensada para el celular. |
| **Tablero de hacienda** | Para Dirección: el stock y su evolución en un período (ver el capítulo 10). Solo con el reporte *Ganadería* tildado. |
| **Stock de hacienda** | Cuánta hacienda hay, a hoy o a cualquier fecha. |
| **Tropas** | Listado de tropas y la ficha de cada una, con su historial. |
| **Pesadas y GMD** | Cuánto está engordando cada tropa (ver el capítulo 07). |
| **Sanidad** | Vacunas, desparasitaciones y tratamientos de todas las tropas (ver el capítulo 08). |
| **Alimentación** | Las entregas de alimento a todas las tropas (ver el capítulo 09). |
| **Costos** | Costo de cada tropa y resultado de las ventas (ver el capítulo 09). |
| **Alertas sanitarias** | Lo que hay que atender: próximas aplicaciones, mortandad alta, carencias (ver el capítulo 08). El número rojo junto a *Ganadería* cuenta estas alertas. |
| **Movimientos** | Todos los movimientos cargados, con filtros. Desde acá se ve el detalle de cada uno y el Administrador lo edita o lo anula. |
| Haciendas (historial) | Los registros anteriores a este módulo. Solo consulta. |

## 3. Cargar movimiento

Se elige **qué pasó** y aparecen solo los campos que hacen falta. Cada campo tiene una ayuda debajo.

| Movimiento | Cuándo se usa | Efecto en el stock |
|---|---|---|
| **Ingreso** | Entra hacienda: compra, recepción de hotelería o nacimiento | **Suma.** Crea una tropa nueva. |
| **Traslado** | La tropa (o una parte) cambia de depósito | No cambia el total |
| **Pesada** | Se pesó la tropa o una muestra (ver el capítulo 07) | No cambia las cabezas; actualiza los kilos |
| **Alimentación** | Entrega de alimento a una tropa (ver el capítulo 09) | No cambia el stock; suma al costo |
| **Sanidad** | Vacunación, desparasitación o tratamiento (ver el capítulo 08) | No cambia el stock |
| **Mortandad** | Mueren animales | **Resta** |
| **Salida / Venta** | Venta a frigorífico o consignatario, devolución de hotelería, consumo propio | **Resta** |
| **Cambio de categoría** | Por ejemplo, de Ternero a Novillito | No cambia el total |
| **Ajuste** | Corregir una diferencia de recuento o de kilos | Suma o resta |

### Datos a tener en cuenta

- **Fecha:** el día en que ocurrió, aunque se cargue después. No puede ser futura.
- **Ingreso por hotelería:** hay que indicar el **propietario** de la hacienda. La tropa queda como *De terceros*.
- **Ingreso — kilos totales:** el peso de toda la tropa, ya con el desbaste descontado. Los kilos por cabeza se calculan solos.
- **Traslado o cambio de categoría de una parte:** si se indican menos cabezas que las de la tropa, esos animales forman una **tropa nueva**. Si se deja vacío, se mueve toda la tropa.
- **Mortandad:** la **causa** se elige de una lista. El detalle va en la observación.
- **Salida — kilos reales:** si se pesó al cargar, se pone ese peso. Si no, el sistema usa el peso promedio de la tropa.
- **Precio de compra y de venta:** en un ingreso por compra y en una venta a frigorífico o consignatario se puede poner el precio por kg o el importe total (ver el capítulo 09).
- **Ajuste:** el **motivo es obligatorio**.
- **Vendedor, cliente, consignatario y propietario:** se buscan escribiendo parte del nombre y se eligen de la lista.

El aviso por mail de cada **Ingreso** (a quien lo cargó, con copia a logística) está **desactivado** por ahora. Si se necesita, lo activa el Administrador del sistema.

## 4. Stock de hacienda

Muestra arriba el **total de cabezas y kilos**, cuántas son **propias** y cuántas **de terceros**. Abajo, el detalle por establecimiento: depósito, categoría, tenencia, cabezas, kilos, kilos por cabeza y **carga** (cabezas por hectárea).

- **Fecha:** cambiándola se ve cuánta hacienda había ese día.
- Se puede filtrar por establecimiento, categoría y tenencia.
- El botón **Excel** descarga lo que se está viendo.
- El botón **Imprimir** lo saca en hoja A4 (o como PDF), sin el menú ni los filtros. Arriba indica qué establecimiento, categoría y tenencia se eligieron.

## 5. La ficha de una tropa

Entrando a una tropa se ve:

- **Cabezas, kilos, kilos por cabeza y mortandad** (cantidad y porcentaje sobre las ingresadas).
- Categoría, ubicación actual, tenencia y propietario.
- El **peso y la GMD** (capítulo 07) y la **sanidad**, con la carencia vigente y el costo sanitario (capítulo 08).
- La **alimentación** y los **costos y resultado** de la tropa (capítulo 09).
- El **historial**: cada movimiento con su fecha, cantidad, quién lo cargó y cuándo.

Lo único que se edita en la ficha es el **nombre** y la **observación**.

El botón **Imprimir** saca la ficha completa en hojas A4, sin el menú ni los botones: datos de la tropa, peso y GMD con el gráfico, sanidad, alimentación, costos e historial. Al final indica la fecha y quién la imprimió. También se puede **guardar como PDF**, eligiendo "Guardar como PDF" como impresora.

### Ver, editar y anular un movimiento

En **Ganadería → Movimientos**, cada renglón tiene dos botones. También se llega desde el historial de la ficha de la tropa, con **Ver detalle** y el lápiz.

- **Ver** (ojo, todos los usuarios): muestra el detalle completo del movimiento. Incluye la tropa, el depósito, las cantidades, el precio, el transporte, el documento, quién lo cargó y quién lo corrigió. En un traslado o una división se ven los dos renglones. Con el botón **Imprimir** sale en hoja A4, sin el menú, o se guarda como PDF.
- **Editar** (lápiz, solo Administrador): corrige el movimiento sin tener que borrarlo.

| Movimiento | Qué se puede corregir |
|---|---|
| Todos | Fecha y observación. La fecha tiene que quedar entre el movimiento anterior y el siguiente de la tropa. |
| Ingreso y apertura | Vendedor, consignatario, transporte, documento y precio. |
| Salida / venta | Tipo de salida, cliente, destino, consignatario, transporte, documento y precio. |
| Mortandad | Causa de muerte. |
| Traslado, división y cambio de categoría | Solo fecha y observación (se cambian en los dos renglones). |
| Pesada | Lleva a la pantalla **Corregir pesada** (ver el capítulo 07). |

**Cabezas y kilos:** se pueden corregir en un ingreso, apertura, mortandad o ajuste, **solo si es el último movimiento de la tropa**. Lo que vino después se calculó con esas cantidades; por eso, si hay movimientos posteriores, los campos aparecen con un candado. En una mortandad, los kilos se recalculan solos con el peso promedio.

Si se cambia la fecha de un ingreso, también cambia la fecha de alta de la tropa. Esa fecha no puede quedar después de un tratamiento o una entrega de alimento ya cargados.

En el detalle, el listado y el historial queda registrado **quién corrigió y cuándo**.

### Anular un movimiento (solo Administrador)

Dentro de **Editar**, abajo, está el botón **Anular**. Borra el movimiento del historial y el stock vuelve a como estaba antes. No se puede deshacer.

Solo se puede anular el **último** movimiento de la tropa. Si hay movimientos posteriores, el botón aparece deshabilitado: primero hay que anular los más recientes. En un traslado o una división se anulan los dos renglones, y si se había formado una tropa nueva, desaparece. El botón rojo del historial de la ficha hace lo mismo.

## 6. Catálogos (solo Administrador)

En **ABM → Ganadería**:

| Catálogo | Para qué |
|---|---|
| **Categorías de hacienda** | Novillito, Ternera, Vaca, Toro… Si falta una, se agrega acá. El *grupo* las reúne en los reportes y el *código Finnegans* permite cruzar con ese sistema. |
| **Depósitos** | Los potreros y corrales de cada establecimiento, con su superficie. |
| **Causas de mortandad** | La lista que aparece al cargar una muerte. |
| **Productos sanitarios** | Vacunas, antiparasitarios y medicamentos, con su dosis sugerida y sus días de carencia (ver el capítulo 08). |
| **Alimentos** | Maíz, silo, rollos, balanceado… con su unidad y su precio vigente (ver el capítulo 09). |

Lo que ya se usó **no se puede eliminar**, para no perder el historial: se **desactiva** y deja de aparecer en las cargas.

## 7. El stock inicial

El stock con el que arrancó el módulo se cargó desde las existencias de Finnegans como movimientos de **Apertura (saldo inicial)**: una tropa por cada combinación de categoría, depósito y propietario. A partir de ahí, el stock se arma con lo que ingresa, menos lo que sale, lo que muere y los cambios de categoría.

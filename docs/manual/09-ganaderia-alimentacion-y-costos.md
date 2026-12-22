# Ganadería: alimentación y costos

Esta parte del módulo responde a dos preguntas: **¿cuánto comió cada tropa?** y **¿cuánto nos cuesta cada tropa y cuánto ganamos al venderla?** Se apoya en las tropas del capítulo 06, las pesadas del 07 y la sanidad del 08.

**Quién lo usa:** los usuarios con rol **Ganadero** y el **Administrador**. Solo el Administrador carga alimentos en el catálogo, elimina entregas y carga precios después.

## 1. Conceptos

| Concepto | Qué es |
|---|---|
| **Entrega de alimento** | Lo que se le dio a una tropa en un momento: maíz, silo, rollos, balanceado… **No cambia el stock.** Suma al costo de la tropa. |
| **Precio vigente** | El precio actual de cada alimento en el catálogo. Se propone al cargar una entrega y se puede cambiar. |
| **Costo de la tropa** | Compra + sanidad + alimentación. **No se guarda**: el sistema lo calcula cada vez con lo que está cargado. |
| **Resultado de una venta** | Precio de venta menos la parte del costo que se llevaron las cabezas vendidas. |
| **Conversión alimenticia** | Kilos de alimento por cada kilo que ganó la hacienda. Cuanto más bajo, mejor. |

## 2. Antes de empezar: el catálogo de alimentos (Administrador)

**ABM → Ganadería → Alimentos.** El catálogo **arranca vacío**: hay que cargar lo que se usa en el campo.

| Campo | Qué se anota |
|---|---|
| **Nombre** | Cómo se lo conoce. No puede repetirse. Ej.: *Maíz grano*, *Rollo de alfalfa*. |
| **Tipo** | Grano, silo, rollo, balanceado, núcleo, subproducto u otro. |
| **Unidad** | En qué se entrega: kg, tn, rollo, fardo, bolsa… |
| **Kg por unidad** | Solo si la unidad no es kg ni tn. Ej.: un rollo de 450 kg. Con este dato el sistema pasa las entregas a kilos. |
| **Precio** | El precio actual **por unidad** (por kg, por tonelada, por rollo…). |
| **Rige desde** | Desde cuándo vale ese precio. Si se cambia el precio y se deja vacío, toma la fecha de hoy. |

**Cambiar el precio no modifica las entregas ya cargadas**: cada entrega guarda el precio que se usó ese día.

Un alimento que ya se usó **no se puede eliminar**: se desactiva y deja de aparecer en las cargas.

## 3. Cargar una entrega de alimento

**Ganadería → Cargar movimiento → Alimentación.** También se llega con el botón **Cargar alimentación** de la ficha de la tropa.

| Campo | Qué se anota |
|---|---|
| **Fecha** | El día de la entrega. |
| **Tropa** | La tropa que recibió el alimento. |
| **Alimento** | Del catálogo. Al elegirlo aparecen su unidad y su precio. |
| **Cantidad entregada** | Lo que se le dio **a toda la tropa** en esa entrega, en la unidad del alimento. |
| **Precio** | Viene del catálogo. Si ese día se pagó otro precio, se cambia. Vacío = el precio vigente. |

Debajo se ve el cálculo: kilos totales, kilos por cabeza e importe.

### Reglas

- La tropa tenía que tener hacienda en la fecha de la entrega.
- La cantidad tiene que ser mayor que cero.
- Si el alimento no tiene precio, la entrega se guarda igual pero **sin importe**, y el costo de la tropa avisa que está incompleto.

### Corregir una entrega (solo Administrador)

Una entrega mal cargada se corrige con el botón del lápiz, en la sección **Alimentación** de la ficha de la tropa o en **Ganadería → Alimentación**. Se pueden cambiar la fecha, el alimento, la cantidad, el precio y la observación. Al guardar se recalculan los kilos, los kilos por cabeza y el importe, y con ellos el **costo de la tropa**. Si se cambia el alimento, se propone su precio vigente.

En la ficha queda la línea *Corrigió …* con el nombre de quien la corrigió y la fecha. Si la entrega se cargó en **otra tropa**, hay que eliminarla y cargarla de nuevo en la correcta.

## 4. Precio de compra y de venta

Al cargar un **Ingreso por compra** o una **Salida / Venta a frigorífico o a consignatario** aparece la caja **Precio**:

- Se puede poner el **precio por kg** o el **importe total**. El otro se calcula solo.
- Si se ponen los dos, **manda el importe** y el precio por kg se recalcula.
- Es opcional: si todavía no se sabe, se deja vacío y se carga después.

### Cargar el precio después (Administrador)

En el **historial** de la ficha de la tropa, las compras y las ventas tienen un botón **$**. Abre un formulario corto para cargar o corregir el precio, sin tocar las cabezas ni los kilos.

En las tropas que vinieron del **stock inicial** (Apertura) también se puede cargar su valor con ese botón.

## 5. Alimentación (todas las tropas)

**Ganadería → Alimentación.** Todas las entregas, con filtros por alimento, establecimiento y fechas. Arriba se ven los totales: kilos entregados, importe y cantidad de entregas. El botón **Excel** descarga lo que se está viendo.

### El detalle de una entrega

Al hacer clic en el **nombre del alimento**, o en el botón del **ojo**, se abre el detalle de la entrega. El ojo también está en la sección **Alimentación** de la ficha de la tropa. Muestra:

- **La entrega:** fecha, cantidad (y su equivalente en kg si se cargó en rollos, fardos o bolsas), kilos por cabeza según las cabezas que tenía la tropa ese día, importe e importe por cabeza.
- **Alimento y precio:** el precio que se usó en la entrega y el **precio del catálogo hoy**. Si son distintos, la entrega conserva el suyo: un cambio en el catálogo no la modifica.
- **Eficiencia de la tropa:** la **conversión alimenticia** (kilos de alimento por cada kilo de carne producido) y el **costo por kg producido**.
- **La tropa hoy:** cabezas y kilos, último peso, GMD y el costo total de alimentación. Si alguna entrega no tiene precio, lo avisa.
- **Entregas de alimento a la tropa:** todas, con la actual resaltada y el total.

El botón **Imprimir** lo saca en hoja A4 (o como PDF), sin el menú ni los botones. El botón **Editar** solo lo ve el Administrador.

## 6. Costos y resultado de una tropa

En la ficha de la tropa, la sección **Costos y resultado** muestra:

| Indicador | Cómo se calcula |
|---|---|
| **Costo de la hacienda actual** | Lo que cuestan las cabezas que quedan: compra + sanidad + alimentación. Debajo, el costo por cabeza. |
| **Costo por kg en pie** | Costo actual ÷ kilos actuales. |
| **Costo por kg producido** | (Sanidad + alimentación) ÷ kilos que ganó la tropa (pesadas y ajustes de peso). |
| **Conversión alimenticia** | Kilos de alimento ÷ kilos ganados. Ej.: 7,0 a 1. |

Debajo, una tabla con cada rubro dividido en **lo que sigue en la hacienda**, **lo que salió con las ventas** y el **total**, y otra con cada **venta y su resultado**.

### Cómo se reparte el costo

- **Cuando salen cabezas vendidas**, se llevan su parte del costo: *cabezas que salen ÷ cabezas que había*. Ejemplo: si había 58 y se venden 29, se lleva la mitad del costo acumulado hasta ese día.
- **Cuando una tropa se divide** (traslado o cambio de categoría de una parte), la tropa nueva **hereda** su parte del costo con la misma cuenta.
- **Los animales muertos no se llevan costo**: lo absorben los que quedan. Por eso la mortandad encarece el costo por cabeza.
- **No incluye** gastos de estructura (personal, arrendamiento, fletes…).

### Avisos

Si falta un dato, la sección lo avisa en amarillo:

- **Compra sin precio** (solo en las tropas propias): el costo no incluye la compra.
- **Entregas de alimento sin precio.**
- **Venta sin precio**: no se puede calcular su resultado.

## 7. Costos (todas las tropas)

**Ganadería → Costos.** Una fila por tropa con cabezas, compra, sanidad, alimentación, costo actual, costo por cabeza, costo por kg producido, conversión y resultado. Arriba, los totales y el **resultado de las ventas**.

- Se puede filtrar por establecimiento.
- **Incluir tropas cerradas** muestra también las que ya se vendieron completas, para ver su resultado.
- El signo **!** junto a una tropa indica que le falta algún precio.
- El botón **Excel** descarga lo que se está viendo.

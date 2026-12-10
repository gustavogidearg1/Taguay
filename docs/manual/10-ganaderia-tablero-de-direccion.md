# Ganadería: tablero de Dirección

El tablero responde a una pregunta: **¿cuánta hacienda tenemos y cómo fue cambiando?** Muestra el stock al cierre de un período, su evolución mes a mes y de dónde sale la diferencia. Se arma solo con lo que se carga en el módulo (capítulos 06 a 09): no hay que cargar nada aparte.

**Quién lo ve:** los usuarios que tienen tildado el reporte **Ganadería** en *Usuarios*, y el Administrador. No hace falta tener el rol Ganadero. Si el usuario está limitado a algunos establecimientos, el tablero muestra solo esos (ver el capítulo 01, punto 8).

**Cómo se llega:** desde **Ganadería → Tablero de hacienda**. Por ahora la tarjeta **Ganadería** del Home sigue abriendo el Power BI *Resultado Ganadero*.

## 1. El período

Arriba se eligen las fechas **Desde** y **Hasta**, y opcionalmente un **establecimiento** y la **tenencia** (propia o de terceros). Los botones de **Período** cargan las fechas de un clic:

| Botón | Período |
|---|---|
| **Este mes** | Del 1 del mes a hoy. |
| **Últimos 12 meses** | 12 meses contando el actual: del 1 del mes de hace 11 meses a hoy. Es el período con el que abre el tablero. |
| **Este año** | Del 1 de enero a hoy. |
| **Año anterior** | Del 1 de enero al 31 de diciembre del año pasado. |

El tablero muestra como máximo 5 años, y nunca fechas futuras.

> El módulo arrancó con la carga del **stock inicial** (Apertura). Si el período incluye ese día, el tablero lo avisa: antes de esa fecha no hay datos, y la variación del período incluye esa carga.

## 2. El resumen

| Indicador | Qué muestra |
|---|---|
| **Cabezas** | El stock al día *Hasta*. Debajo, cuántas cabezas más o menos que al empezar el período. |
| **Kilos** | Los kilos al día *Hasta*, y los que había al empezar. |
| **Kg por cabeza** | El peso promedio al cierre y al inicio. |
| **Propias · de terceros** | Cuántas cabezas son de Taguay y cuántas están en hotelería, con su porcentaje. |

## 3. Evolución del stock

Un gráfico de columnas con las **cabezas al cierre de cada mes**: en verde las propias y en azul las de terceros. El último mes se corta en la fecha *Hasta*.

- Pasando el mouse (o tocando, en el celular) sobre una columna se ve el detalle: cabezas, propias, de terceros, kilos y kilos por cabeza.
- El botón **Ver como tabla** muestra los mismos números en una tabla.
- En el celular el gráfico se desliza de costado y arranca mostrando el último mes.

## 4. Qué pasó en el período

Una tabla que explica la diferencia entre el stock al inicio y al cierre, **concepto por concepto**, en cabezas y en kilos:

| Concepto | Qué es |
|---|---|
| **Saldo inicial cargado (apertura)** | La carga del stock inicial del módulo. |
| **Compras, nacimientos, hotelería recibida** | Los ingresos. Suman. |
| **Ventas, devolución de hotelería, consumo propio** | Las salidas. Restan. |
| **Mortandad** | Restan. |
| **Engorde (pesadas)** | Los kilos que sumaron las pesadas. Solo cambia los kilos. |
| **Ajustes de recuento** | Las correcciones de conteo. |
| **Traslados entre establecimientos (neto)** | Solo aparece al mirar algunos establecimientos y no todos: lo que entró menos lo que salió hacia otros campos de Taguay. |

**Stock al inicio + cada concepto = stock al cierre.** Los traslados y los cambios de categoría dentro de Taguay no cambian el total.

## 5. Por establecimiento y por categoría

Dos tablas con el stock al día *Hasta*:

- **Por establecimiento:** cabezas, variación del período, propias, de terceros, kilos, kilos por cabeza, **superficie ocupada** (la suma de los depósitos con hacienda) y **carga** (cabezas por hectárea). Si un depósito no tiene la superficie cargada en *ABM → Ganadería → Depósitos*, no se cuenta.
- **Por categoría:** cabezas, variación, porcentaje del total, kilos y kilos por cabeza.

Quien tiene el rol Ganadero ve al pie un enlace a **Stock de hacienda**, con el detalle por depósito y por tropa.

## 6. Excel

El botón **Excel** descarga el **stock al cierre de cada mes** del período, con una fila por establecimiento, categoría y tenencia: mes, fecha de corte, cabezas, kilos y kilos por cabeza. Sirve para armar tablas dinámicas o para leerlo desde Power BI.

## 7. Resultado Ganadero (Power BI)

El botón **Resultado Ganadero (Power BI)** abre el mismo reporte de Power BI que abre la tarjeta **Ganadería** del Home.

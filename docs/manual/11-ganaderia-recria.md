# Ganadería: recría

El informe responde a una pregunta: **¿cómo le fue a la hacienda en la recría?** Para cada tropa muestra cuándo entró, cuánto engordó, cuánto costó y cómo terminó. Se arma solo con lo que ya se carga en el módulo (capítulos 06 a 09): no hay que cargar nada aparte.

**Quién lo ve:** el rol Ganadero y el Administrador. Si el usuario está limitado a algunos establecimientos, ve solo esos (ver el capítulo 01, punto 8).

**Cómo se llega:** desde **Ganadería → Recría**.

## 1. Cómo se carga la recría

La recría se informa con la **categoría** de la tropa. En el catálogo ya están **Ternera Recría** y **Ternero Recría**.

| Momento | Qué se carga en *Cargar movimiento* |
|---|---|
| Un ternero propio **entra a recría** (por ejemplo, después del destete) | **Cambio de categoría**: Ternero → Ternero Recría. Si pasa solo una parte, esa parte queda como una tropa nueva. |
| Se **compra** hacienda para recriar | **Ingreso → Compra**, ya con la categoría Ternero/Ternera Recría. |
| **Durante** la recría | **Pesadas** (para saber cuánto engorda), **Alimentación** y **Sanidad**, como en cualquier tropa. |
| **Termina** la recría | **Cambio de categoría** a Novillito, Vaquillona o la de feedlot, o **Salida / Venta**. |

**Importante:** sin pesadas no se puede saber cuánto engordó la tropa. Conviene pesar al entrar (o usar el peso de compra) y antes de salir de la recría.

## 2. Cómo se arma la etapa

- **Entrada:** el día en que la tropa pasó a una categoría de recría, o el día en que entró ya en esa categoría (compra o saldo inicial).
- **Salida:** el cambio de categoría de **toda** la tropa a una que no es de recría, o el día en que la tropa se quedó sin cabezas (por ejemplo, una venta). Si no pasó ninguna de las dos cosas, figura **En recría**.
- **Tropa que salió de otra:** si una parte de una tropa en recría se separa (por un traslado o una división), la tropa nueva **sigue la misma etapa**: empieza el día y con el peso de la de origen, y trae su parte del costo de esos días. En el informe figura *Venía de la tropa …*.
- **Parte que pasa a otra categoría:** si solo una parte cambia, por ejemplo a Novillito, la tropa sigue en recría con el resto. El informe lo indica como *N cab. pasaron antes a otra categoría*.

## 3. Qué muestra

Arriba, los totales de lo que se está viendo:

| Indicador | Qué es |
|---|---|
| **En recría hoy** | Cabezas, tropas y kilos que están en recría ahora. |
| **GMD de la etapa** | Ganancia diaria promedio por cabeza en la recría, y cuántos días dura en promedio. Se mide entre pesos reales (ver abajo). |
| **Costo por kg producido** | Sanidad + alimentación de la etapa ÷ kilos ganados. |
| **Mortandad en la etapa** | Cabezas muertas durante la recría y el % sobre las que entraron. |

Debajo, una fila por tropa: entrada (fecha, cómo entró, cabezas), salida (fecha y motivo, o *En recría*), días, kilos por cabeza al entrar y al final, **GMD**, mortandad y **costo de la etapa** (total, por kilo producido y conversión alimenticia). El código de la tropa abre su ficha.

Si alguna tropa no tiene pesadas en la etapa, o hay entregas de alimento sin precio, aparece un aviso amarillo.

### Cómo se calcula la GMD

La GMD se mide **entre dos pesos reales**: el último antes de entrar a recría (el de compra, el saldo inicial o una pesada) y la **última pesada de la etapa**. Es la misma cuenta que hace la ficha de la tropa.

Por ejemplo: una tropa comprada el 24/10 a 180 kg, que pasa a recría el 03/11, se pesa el 03/12 a 220 kg y sale a Novillo el 23/12. La etapa dura **50 días** (03/11 → 23/12), pero la GMD es 40 kg ÷ **40 días** entre pesadas = **1,000 kg/día**. Los 20 días que pasaron después de la última pesada no se cuentan, porque no sabemos cuánto engordó en ese tiempo. Por eso conviene **pesar justo antes de que termine la recría**.

En la tabla, debajo de la GMD, figura *en N días entre pesadas*.

## 4. Filtros

- **Etapa:** todas, solo las que están **en recría hoy** o solo las **terminadas**.
- **Establecimiento.**
- **Categorías que cuentan como recría:** vienen tildadas las que dicen "Recría" en el nombre. Si en el campo se usa otra categoría para la recría, se tilda acá.

## 5. Excel e impresión

- **Excel** descarga todas las columnas, incluidas algunas que no entran en pantalla: cabezas vendidas, separadas a otras tropas, costo de sanidad y de alimentación por separado, kilos de alimento y entregas sin precio.
- **Imprimir** lo saca en hoja A4 (o como PDF), sin el menú ni los filtros. Arriba indica qué se filtró.

## 6. Qué no incluye

- La **compra** de la hacienda: el costo de la etapa es lo que se gastó *durante* la recría (sanidad y alimentación). El costo total de la tropa está en **Costos** (capítulo 09).
- Gastos de estructura (personal, arrendamiento…).

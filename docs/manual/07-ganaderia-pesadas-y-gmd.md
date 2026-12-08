# Ganadería: pesadas y GMD

Esta parte del módulo responde a la pregunta **¿cuánto está engordando cada tropa?** Se apoya en las tropas y el stock del capítulo anterior.

**Quién lo usa:** usuarios con rol **Ganadero** y el **Administrador**.

## 1. Tres conceptos

| Concepto | Qué es |
|---|---|
| **Pesada** | Un peso real, tomado en la balanza. Se puede pesar toda la tropa o una **muestra**. |
| **GMD** | Ganancia media diaria: los kilos que gana cada animal por día. **No se carga: la calcula el sistema.** |
| **Peso proyectado** | Una estimación del peso de hoy, hecha con el último peso real y la última GMD. No es una pesada ni la reemplaza. |

## 2. Cargar una pesada

**Ganadería → Cargar movimiento → Pesada.** También se llega con el botón **Cargar pesada** de la ficha de la tropa o de la pantalla *Pesadas y GMD*.

| Campo | Qué se anota |
|---|---|
| **Fecha** | El día en que se pesó. |
| **Tropa** | La tropa pesada. Al elegirla se ve cuántas cabezas tiene y con qué peso figura. |
| **Cabezas pesadas** | Cuántos animales pasaron por la balanza. Puede ser una muestra. |
| **Kilos de balanza** | El total que sumaron esos animales. |
| **Desbaste (%)** | Opcional. Si se completa, el sistema lo descuenta y trabaja con el peso neto. |

Antes de guardar, el formulario muestra el **promedio por cabeza** y cuánto ganó o perdió la tropa respecto de lo que figuraba.

### Qué pasa al guardar

- El promedio de la muestra pasa a ser el **peso de toda la tropa**. Ejemplo: se pesan 20 animales de una tropa de 100 y dan 223 kg de promedio; la tropa pasa a figurar con 22.300 kg.
- El **Stock de hacienda** muestra ese peso nuevo.
- Las **cabezas no cambian**.
- En el historial de la tropa queda la pesada, con quién la cargó y cuándo.

### Reglas

- No se pueden pesar más cabezas que las que tiene la tropa.
- La pesada no puede tener fecha anterior al último movimiento de la tropa.
- El desbaste no puede superar el 20 %.

### La pesada de carga

Cuando en una **Salida / Venta** se completan los **kilos reales**, el sistema guarda sola una *pesada de carga*. No hay que cargarla aparte, y también cuenta para la GMD.

## 3. Cómo se calcula la GMD

```
GMD = (promedio de esta pesada − promedio de la pesada anterior) ÷ días entre las dos
```

Ejemplo: una tropa ingresa el 1/10 con 200 kg por cabeza. El 31/10 se pesa una muestra y da 223 kg.
GMD = (223 − 200) ÷ 30 = **0,767 kg por día**.

- La primera pesada se compara contra el **peso inicial** de la tropa (el del ingreso o la apertura).
- No hace falta pesar los mismos animales cada vez: se comparan promedios.
- Si dos pesadas son del mismo día, no hay GMD (no pasaron días).

## 4. La ficha de la tropa: Peso y GMD

| Dato | Qué significa |
|---|---|
| **Último peso** | El promedio de la última pesada y hace cuántos días fue. |
| **GMD último período** | La ganancia diaria entre las dos últimas pesadas. |
| **GMD acumulada** | La ganancia diaria desde el peso inicial hasta la última pesada. |
| **Peso proyectado hoy** | Último peso + última GMD × días transcurridos. Es una estimación. |

Debajo hay un **gráfico** con la evolución del peso (la línea punteada azul es la proyección a hoy) y una **tabla** con todas las pesadas.

En la tabla, las columnas **Proyectado** y **Desvío** comparan cada pesada contra lo que se esperaba:

- **Proyectado:** lo que tendría que haber pesado la tropa si seguía con la GMD del período anterior.
- **Desvío:** el peso real menos el proyectado. En rojo si engordó menos de lo esperado.

Al pie figuran los **kilos producidos** por la tropa: lo que ganó cada cabeza, multiplicado por las cabezas que había en cada período.

## 5. Pesadas y GMD (el tablero)

**Ganadería → Pesadas y GMD** muestra una fila por tropa: último peso, **días sin pesar**, GMD del último período, GMD acumulada y peso proyectado a hoy.

- En amarillo, las tropas que llevan **30 días o más sin pesar**.
- Se puede filtrar por establecimiento y ver también las tropas cerradas.
- El botón **Excel** descarga todas las pesadas con su GMD, para analizar o llevar a Power BI.

## 6. Corregir una pesada (solo Administrador)

Una pesada se elimina como cualquier movimiento: desde el historial de la tropa, y solo si es lo **último** que le pasó. El peso de la tropa vuelve al que tenía antes. Después se carga de nuevo con los datos correctos.

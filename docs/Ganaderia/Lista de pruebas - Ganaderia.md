# Lista de pruebas — Ganadería en el hosting

Para hacer en **sistema.taguay.com.ar** después de subir los permisos por establecimiento.
Acompaña a la presentación *Ganaderia - Guia de uso.pptx*.

**Antes de empezar**

- Elegí una **tropa chica propia** que ya exista (por ejemplo, una de pocas cabezas). Anotá su código: ______
- Anotá cómo está antes de probar: cabezas ______ · kilos ______ · número rojo del menú Ganadería ______
- Las pruebas 1 y 2 (catálogos) son **reales**: lo que cargues queda. El resto se borra al final (prueba 10).
- Si algo da distinto de lo esperado: sacá una captura y anotá qué cargaste.

Marcá cada casilla cuando dé lo esperado.

---

## 1. Catálogo de alimentos (Administrador)

**ABM → Ganadería → Alimentos**

- [ ] Cargar un alimento en **kg** con precio (ej.: *Maíz grano*, $ 220). → Aparece en la lista con "$ 220,00 / kg" y la fecha desde la que rige.
- [ ] Cargar uno en **rollos** con "kg por unidad" (ej.: 450). → Debajo del nombre dice "Por rollo de 450 kg".
- [ ] Intentar cargar dos veces el mismo nombre. → No lo deja: avisa que ya existe.
- [ ] Cargar el resto de los alimentos reales que se usan en el campo.

## 2. Catálogo de productos sanitarios (Administrador)

**ABM → Ganadería → Productos sanitarios**

- [ ] Cargar los productos reales con los **días de carencia del marbete**.
- [ ] Un producto con carencia (ej.: ivermectina, 35 días) aparece con su carencia en la lista.

## 3. Entrega de alimento (Ganadero)

**Ganadería → Cargar movimiento → Alimentación**, sobre la tropa de prueba.

- [ ] Al elegir el alimento, el precio se completa solo con el del catálogo.
- [ ] Cargar **1.000 kg** de un alimento de $ 220/kg. Antes de guardar, el cuadro verde muestra **$ 220.000** y los kg por cabeza (1.000 ÷ cabezas de la tropa).
- [ ] Guardar. En la ficha de la tropa, sección **Alimentación**, aparece la entrega con ese importe.
- [ ] El **stock no cambia**: la tropa sigue con las mismas cabezas y kilos.
- [ ] Cargar una entrega en **rollos** (ej.: 2 rollos de 450 kg). → Se ve "2 rollos · 900 kg".
- [ ] Intentar cargar con fecha **futura**. → No lo deja.

## 4. Tratamiento sanitario (Ganadero)

**Ganadería → Cargar movimiento → Sanidad**, sobre la tropa de prueba.

- [ ] Al elegir el producto se completan la dosis, la unidad y los días de carencia.
- [ ] Debajo de los días aparece "Carencia hasta el dd/mm/aaaa" (fecha + días de carencia).
- [ ] Dejar una **próxima aplicación** para dentro de 3 días.
- [ ] Guardar. En la ficha de la tropa: la insignia amarilla **"Carencia hasta…"** junto al código y el tratamiento en la sección Sanidad.
- [ ] En **Alertas sanitarias** aparece la próxima aplicación en "Para revisar" y la tropa en "Tropas en carencia". El número rojo del menú sube en 1.

## 5. Pesada (Ganadero)

**Ganadería → Cargar movimiento → Pesada**, sobre la tropa de prueba.

- [ ] Cargar todas las cabezas y un total de kilos un poco mayor al actual. → El cuadro verde muestra el promedio por cabeza y cuánto ganó.
- [ ] Guardar. En la ficha, sección **Peso y GMD**: el nuevo peso, la GMD del último período y el punto nuevo en el gráfico.

## 6. Costos (Administrador)

- [ ] En la ficha de la tropa de prueba, sección **Costos y resultado**: la alimentación y la sanidad cargadas suman en sus renglones.
- [ ] Si la tropa no tiene precio de compra, aparece el aviso amarillo. *(Es lo esperable en las tropas del stock inicial.)*
- [ ] **Ganadería → Costos**: la tropa aparece con los mismos importes que en su ficha.
- [ ] El botón **Excel** descarga el archivo y abre bien.

## 7. Tablero de hacienda (usuario con permiso de reporte ganadero)

**Ganadería → Tablero de hacienda**

- [ ] Abre con los últimos 12 meses. El stock al cierre coincide con el total de **Stock de hacienda**.
- [ ] Cambiar el período con los botones (Este mes, Este año…). → Los números cambian.
- [ ] Filtrar por un establecimiento. → Solo cuenta ese campo.
- [ ] El botón **Excel** descarga el archivo.
- [ ] La tarjeta de Ganadería del **Home** sigue abriendo el Power BI (no cambió).

## 8. Permisos por campo (Administrador + usuario Ganadero)

**Usuarios → Editar** un usuario con rol Ganadero que **no** sea Administrador.

- [ ] Tildarle **un solo campo** y guardar. En el listado de usuarios, la columna "Campos (Ganadería)" muestra ese campo.
- [ ] Entrar con ese usuario (otro navegador o ventana de incógnito):
  - [ ] **Stock de hacienda**: aparece solo su campo.
  - [ ] **Tropas**, **Pesadas**, **Sanidad**, **Alimentación** y **Costos**: solo tropas de su campo.
  - [ ] **Cargar movimiento**: la lista de tropas solo ofrece las de su campo.
  - [ ] **Alertas**: solo las de su campo, y el número rojo del menú también.
  - [ ] **Tablero de hacienda** (si tiene el permiso): solo su campo.
  - [ ] Pegar en la barra la dirección de una tropa de **otro** campo (ej.: `/ganaderia/tropas/1`). → Error de acceso (403).
- [ ] Como Administrador, intentar **borrar** ese campo en ABM → Establecimientos. → No lo deja, porque está asignado a un usuario.
- [ ] Destildar todos los campos del usuario y guardar. → Vuelve a ver todos.

> El traslado a un campo ajeno conviene probarlo solo en el sistema local: mueve hacienda real.

## 9. Corregir con el lápiz (Administrador)

Antes de la limpieza, en la ficha de la tropa de prueba:

- [ ] Como Ganadero, verificar que **no** aparece el lápiz en Sanidad, Alimentación ni Peso y GMD.
- [ ] Como Administrador, lápiz en una **entrega de alimento**: cambiar la cantidad. → Cambian los kilos, el importe y el costo de la tropa; aparece *Corrigió …*.
- [ ] Lápiz en el **tratamiento**: cambiar la fecha un día. → La carencia se corre un día.
- [ ] Lápiz en la **pesada**: cambiar los kilos. → Cambian el peso y la GMD de la tropa.
- [ ] Si después de la pesada hay una mortandad o una venta, el formulario aparece con **candado**: solo deja cambiar fecha y observación.

## 10. Limpieza (Administrador)

Todo desde la ficha de la tropa de prueba:

- [ ] Borrar las entregas de alimento de prueba (botón rojo en la sección Alimentación).
- [ ] Borrar el tratamiento de prueba (botón rojo en la sección Sanidad). → Desaparecen la carencia y las alertas que generaba.
- [ ] Borrar la pesada de prueba en el **Historial de la tropa**. *Solo se puede borrar el último movimiento de la tropa.*
- [ ] Verificar que la tropa quedó como al principio: cabezas, kilos y número rojo del menú iguales a los anotados.
- [ ] Verificar que el usuario de la prueba 8 quedó sin campos tildados (o con los que corresponden de verdad).

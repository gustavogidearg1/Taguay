# Contexto para Claude Code — AppGanaderia Taguay

> Pegá este archivo completo (o decile a Claude Code que lo lea) al empezar una sesión en Visual Studio Code sobre el repo `gustavogidearg1/Taguay`. Es el resultado de una sesión de **diseño funcional** (sin código) hecha con Claude para definir cómo evolucionar el sistema actual hacia una gestión ganadera integral.

## Instrucciones para Claude Code (leer antes de tocar nada)

1. **Todavía no se escribió ni se debe escribir código de este diseño.** Todo lo que sigue es relevamiento y decisiones funcionales — no hay migraciones, modelos ni tablas nuevas creadas. Si el usuario no pide explícitamente programar, tratá este documento como contexto para seguir definiendo o para armar una propuesta técnica (mapeo a entidades/tablas), no como un pedido de implementación.
2. **El sistema NO se construye desde cero.** Ya existe en producción: `sistema.taguay.com.ar`, repo `gustavogidearg1/Taguay`, Laravel 11 + MySQL, roles/permisos con `spatie/laravel-permission`. Hay convenciones propias del repo en su `CLAUDE.md` (todo en español, estilo visual inspirado en Angular Material, colores `#198754` y `#0d6efd`, no instalar dependencias sin preguntar, no tocar `vendor/`/`node_modules/`). Respetalas.
3. **Reutilizar antes que crear.** La consigna explícita del usuario fue: no asumir que hace falta una tabla nueva si el concepto ya existe en el sistema (`Establecimiento`, `Lote`, `Hacienda`, `Categoria`, `Organizacion`, `Compra`/`SubCompra`, roles). Las decisiones de qué se reutiliza y qué es nuevo están más abajo.
4. **Quedan preguntas de negocio sin responder** (ver sección final). Si el usuario quiere seguir el relevamiento, continuá con esas preguntas antes de proponer diseño técnico definitivo para Costos y Alimentación.
5. Estilo de trabajo que veníamos usando: avanzar con preguntas concretas agrupadas por tema, documentar cada decisión a medida que se toma, y no mezclar "lo que ya existe" con "lo nuevo a definir" sin dejarlo explícito.

---

## 1. Objetivo del proyecto

Diseñar y desarrollar un sistema web integral de gestión ganadera para Taguay S.A. (evolución del sistema Laravel existente), usado desde celular por personal de Campo y desde PC por Administración y Dirección. Debe cubrir establecimientos, potreros/lotes, lotes y animales (manejados por grupo, no individualmente), ingresos, movimientos, pesadas, sanidad, tratamientos, muertes, compras, ventas, costos y stock, con trazabilidad y auditoría, roles y permisos, e indicadores/dashboards para Dirección, preparado para integrarse a futuro con Power BI y APIs. Mobile-first, modular y escalable.

## 2. Relevamiento técnico del sistema existente (repo `gustavogidearg1/Taguay`)

Stack: Laravel 11, MySQL, Vite + Tailwind. Roles/permisos con `spatie/laravel-permission`. **No hay paquete de auditoría instalado** (la auditoría de cambios es 100% a construir, ej. candidato `spatie/laravel-activitylog`).

El sistema hoy es principalmente agrícola/comercial (cotizador de contratos de granos, compras de insumos, rindes de cultivos), con un módulo ganadero muy incipiente. Entidades relevantes ya existentes:

- **`Establecimiento`** (`establecimientos`): solo `nombre` y `ubicacion` (texto libre). `hasMany` Haciendas. ABM simple, solo rol `admin`.
- **`Lote`** (`lotes`): hoy con uso registrado 100% agrícola. Campos: `establecimiento_id`, `campania_id`, `cultivo_id` (opcional), `nombre`, `hectareas`, `ubicacion_referencia`, `latitud`, `longitud`, `link_google_maps`. Tiene `LoteEstado` (histórico agrícola: rinde, lluvia, humedad, silo, transporte de cosecha). **Decisión: `Lote` es y seguirá siendo la unidad física de ubicación tanto para agricultura como para ganadería** (no se crea "Potrero" nuevo). Por ahora no necesita atributos ganaderos propios (aptitud, capacidad de carga).
- **`Hacienda`** (`haciendas`): hoy NO es un animal ni una tropa — es un registro plano de un evento de ingreso/movimiento: `cliente`, `consignatario`, `vendedor`, `categoria_id`, `cantidad`, `transportista`, `patente`, `establecimiento_id`, `destino`, `peso_vivo_menos_8`, `user_id`. No tiene relación con Lote, no genera stock, no tiene contraparte de salida/venta, no hay pesadas de seguimiento ni sanidad. Al crearse, envía un mail a logística. El listado, si el usuario no es `admin`, se filtra solo a los registros cargados por ese mismo usuario. Candidato natural a evolucionar hacia el evento "Ingreso" de Tropa (ver más abajo), pero la decisión final de si se transforma `Hacienda` o se crean entidades nuevas **sigue pendiente**.
- **`Categoria`** (`categorias`): catálogo simple (`nombre`), hoy usado únicamente por Hacienda. Pendiente: ¿se amplía para categorías de hacienda (cría/invernada/edad/sexo) o se separa?
- **`Organizacion`** (`organizaciones`): catálogo liviano (`codigo`, `name`, `fecha`, `descripcion`, `activo`), usado hoy como contraparte de Contratos (venta de granos) y de Compras (insumos). Sin tipificación hoy.
- **Terceros** (proveedores, clientes, frigoríficos, consignatarios, veterinarios, transportistas): no existen como catálogos normalizados — hoy son texto libre en Hacienda/Contrato. Hay un `InvoiceImportController` que extrae `proveedor` y `cuit` de facturas PDF.
- **`Compra` / `SubCompra`**: módulo de compras de insumos/productos, ligado a Organizacion, Campania, Producto, Unidad, Moneda, CondicionPago. Hoy separado del ingreso de hacienda.
- **Roles y permisos actuales**: solo `admin`/`cliente` + permisos de área combinables (`ver_agricola`, `ver_ganadero`, `ver_comercial`). No existe distinción Campo/Administración/Dirección ni scoping de acceso por establecimiento.
- **Power BI**: precedente en `Cultivo.filtro_power_bi` y `Campania`/`Cultivo.codfinneg` (enlace con Finnegans) — buen antecedente para aplicar el mismo criterio a ganadería.

## 3. Criterio general de diseño (transversal a todos los módulos)

El sistema **no debe limitarse a replicar lo que Taguay hace hoy** (algunos procesos, sobre todo Sanidad, se llevan hoy de forma manual y precaria). Se diseña según buenas prácticas de gestión ganadera, anticipando trazabilidad, control, costos, alertas, auditoría y análisis — aunque hoy Taguay no las use todas.

Esto **no implica formularios complejos**: el criterio es **pocos datos obligatorios para Campo + información adicional opcional**, para que la carga desde el celular sea rápida. Los datos complementarios pueden quedar opcionales o completarse después por Administración. La obligatoriedad definitiva de cada campo se resuelve en la etapa de diseño de UX, no en el diseño funcional.

Todo evento/registro ganadero debe conservar como mínimo (el "sobre" transversal de trazabilidad):
- fecha efectiva del evento (cuándo ocurrió realmente el hecho);
- fecha/hora de carga al sistema (cuándo se registró) — **se diferencian explícitamente**, porque Administración puede cargar días después algo que ya ocurrió;
- usuario que realizó la carga, y quién modificó posteriormente si corresponde;
- origen de la carga (Campo, Administración, importación/integración);
- establecimiento y lote involucrados;
- los datos propios de ese tipo de evento.

**Sin flujo de aprobación obligatorio Campo → Administración**: si Campo registra correctamente un evento, el dato queda firme directamente. Administración puede cargar cuando Campo no lo hizo, y completar/corregir cuando corresponda, bajo auditoría.

Los datos relevantes para análisis deben quedar **estructurados** (catálogos, campos numéricos/fecha propios), nunca como texto descriptivo libre, para poder exportarse a Excel, alimentar reportes de Dirección, consumirse desde Power BI, importarse/sincronizarse con otro sistema, y eventualmente exponerse vía API. En reportes y futuras integraciones debe poder distinguirse siempre qué dato es medido (real) y cuál es estimado/proyectado.

## 4. Procesos que debe cubrir el sistema

1. Gestión física: altas/bajas de establecimientos y de lotes; uso de un lote para agricultura y/o ganadería según el momento.
2. Gestión de tropas: alta (por ingreso o nacimiento), división, unificación, cambio de categoría, consulta de composición e historial.
3. Ingreso de hacienda: por compra a terceros (vendedor/consignatario) o por nacimiento propio — suma stock.
4. Movimiento interno de hacienda: entre lotes de un mismo establecimiento o entre establecimientos de Taguay — no altera stock total.
5. Egreso de hacienda: venta a frigorífico, venta a consignatario, o consumo propio — resta stock, con documentación asociada (a terminar de relevar).
6. Mortandad: registro de muertes como evento, con causa — resta stock.
7. Pesadas y seguimiento de peso: pesadas reales (por muestra), cálculo de GMD, proyección de peso, comparación proyectado vs. real.
8. Sanidad y tratamientos: aplicación a tropa completa o parcial, con seguimiento de vencimientos y carencia.
9. Alimentación: registro de consumo de alimento/ración por tropa o lote (nivel de detalle a terminar de definir).
10. Costeo ganadero: costos directos e indirectos (sanitario, alimentación, estructura) — el proceso más pendiente de diseñar.
11. Control de stock de hacienda: foto de existencias a cualquier fecha, por establecimiento/lote/categoría, a partir de movimientos con signo.
12. Gestión de terceros: altas y clasificación de proveedores, clientes, frigoríficos, consignatarios, veterinarios y transportistas.
13. Gestión de usuarios, roles y permisos: Campo (acceso por establecimiento asignado), Administración (acceso amplio, puede completar/corregir), Dirección (consulta e indicadores).
14. Auditoría: trazabilidad de quién creó y quién modificó cada registro.
15. Alertas y tareas: vencimientos sanitarios, tratamientos pendientes, anomalías (mortandad atípica, causas reiteradas).
16. Reportes e indicadores: productivos (peso, GMD, mortandad) y económicos (costos), para Dirección.
17. Exportación/integración: Excel, Power BI, futura API.

## 5. Módulos necesarios (mapeados a lo existente)

| Módulo | Estado |
|---|---|
| Establecimientos | Existe (`Establecimiento`); se mantiene prácticamente igual |
| Lotes | Existe (`Lote`); se mantiene, ahora también usado por ganadería (sin cambios de estructura por ahora) |
| **Tropas** | **Nuevo** — entidad central ganadera, con historial de eventos |
| **Movimientos de hacienda** (ingreso / movimiento interno / egreso) | **Nuevo** — candidato a evolucionar desde `Hacienda` actual |
| **Pesadas** | **Nuevo** |
| **Sanidad** | **Nuevo** |
| **Mortandad** | **Nuevo** (puede modelarse como un tipo de evento dentro de Movimientos — a definir en diseño técnico) |
| **Alimentación** | **Nuevo** |
| Categorías de hacienda | Existe (`Categoria`); se amplía su uso |
| Terceros / Organizaciones | Existe (`Organizacion`); se amplía con tipo/clasificación |
| Compras | Existe (`Compra`/`SubCompra`); se amplía su uso a hacienda, sanidad y alimentación |
| **Costos ganaderos** | **Nuevo** — pendiente de diseño |
| **Stock de hacienda** | **Nuevo** — vista/cálculo derivado de los movimientos, no una tabla editable directamente |
| Roles y permisos | Existe (Spatie); se amplía con Campo/Administración/Dirección y scoping por establecimiento |
| **Auditoría** | **Nuevo** |
| **Alertas y tareas** | **Nuevo** |
| **Indicadores y dashboard de Dirección** | **Nuevo** — al final |
| Exportación / Power BI | Precedente parcial; se extiende a ganadería |

## 6. Modelo funcional de la Tropa (núcleo del sistema)

Taguay **no hace seguimiento individual de animales** (sin caravana/identificación individual en el sistema). La gestión es siempre por grupo. Jerarquía: **Establecimiento → Lote físico → Tropa**. "Tropa" es el nombre adoptado para el agrupamiento de hacienda, para no confundirlo con `Lote` (que es la división física del campo).

Atributos mínimos de una Tropa: categoría, cantidad de cabezas, peso total, peso promedio (calculado), fecha de ingreso, origen, ubicación (lote/establecimiento actual). Debe existir **historial de eventos** de la Tropa: ingreso, pesada, movimiento entre lotes, cambio de categoría, mortandad, sanidad, venta/salida — cada uno con el "sobre" de trazabilidad transversal (sección 3).

**División:** una Tropa puede dividirse, enviando parte de sus animales a otro(s) lote(s) físico(s). Al dividir se usa el peso promedio vigente de la tropa de origen para calcular el peso de cada subgrupo (cantidad × promedio). Ejemplo: tropa de 40 novillos, 12.000 kg, 300 kg/cabeza promedio → al mover 15: Subgrupo A = 15×300 = 4.500 kg, Subgrupo B (25) = 25×300 = 7.500 kg. Se conserva la relación tropa origen → tropas resultantes. Si luego una resultante tiene una pesada real nueva, desde ese momento usa su propio peso (deja de heredar el de origen). Es un evento histórico, nunca sobrescribe.

**Unificación:** animales de 2+ tropas pueden juntarse en una tropa nueva, conservando trazabilidad de las tropas de origen (muchos-a-uno, simétrico a la división). Si hay pesada real al unificar (ej. pesada de carga), esa pesada real prevalece sobre la suma de estimados de origen. División y unificación deben mantener trazabilidad completa (un grafo de relaciones tropa-a-tropa, no solo una tropa "reemplazada").

## 7. Modelo de peso, GMD y proyección

Se distinguen estrictamente **tres naturalezas de peso**, que no deben confundirse:

1. **Peso real:** proviene de una pesada efectiva, con su propio "sobre" de trazabilidad (fecha, usuario, tipo: ingreso / carga / control).
2. **Peso estimado por división:** cantidad × peso promedio de la tropa de origen, usado cuando una tropa se divide sin mediar una nueva pesada real.
3. **Peso proyectado:** estimación calculada (no una pesada) a partir del último peso real conocido, la GMD y los días transcurridos. **Nunca se registra como pesada real ni la reemplaza.**

**Pesada por muestra, no necesariamente de toda la tropa:** las pesadas de control no pesan siempre a todos los animales — se pesan los que entran en el camión usado para pesar. Una pesada registra: cantidad total de cabezas de la tropa en ese momento, cantidad de cabezas efectivamente pesadas (la muestra), peso total real medido de esa muestra, peso promedio de la muestra (calculado), fecha y tipo de pesada. Ejemplo: tropa de 100 novillos, se pesan 40, peso real 13.200 kg → promedio de muestra 330 kg/cabeza. **No se registra 33.000 kg como si fuera un peso real medido de las 100 cabezas** — eso sería un peso total *estimado* de la tropa completa (extrapolado). El sistema distingue siempre: peso total efectivamente medido, peso promedio de la muestra, peso total estimado de la tropa (extrapolado), cantidad de cabezas pesadas, y cantidad total de cabezas de la tropa.

**Pesadas sucesivas = muestras independientes, no seguimiento longitudinal:** no se puede asumir que los mismos animales fueron pesados en dos fechas distintas. **GMD se calcula, no se carga a mano:** `GMD = (diferencia entre promedios de muestras sucesivas) / (días transcurridos)`. Se conserva siempre la cantidad de cabezas pesadas en cada medición. Esa GMD alimenta la proyección de peso futuro, y ante una nueva pesada real debe poder compararse contra lo proyectado.

El sistema debe poder calcular: GMD entre dos pesadas seleccionadas; GMD del último período; GMD acumulada desde el ingreso; kilos ganados por cabeza; kilos totales producidos; evolución histórica del peso; diferencia entre peso proyectado y peso real. **Regla importante:** si durante el período cambia la cantidad de cabezas de la tropa (división, unificación, mortandad, salida parcial), estos cálculos deben respetar esos eventos y no asumir que la composición se mantuvo constante.

Frecuencia relevada de las pesadas de control: cada vez que se hace un remito o movimiento de salida, y en general aproximadamente una vez por semana (no es periodicidad fija, está ligada a la operación logística). Balanza concreta utilizada: sin especificar (no crítico).

## 8. Ingresos, movimientos y salidas

**Ingreso de hacienda:** cabezas que ingresan por primera vez al stock ganadero de Taguay. Orígenes confirmados: **nacimiento propio (parición)** y/o **compra a terceros** (puede tener Vendedor y/o Consignatario asociados, no excluyentes). Incrementa el stock ganadero total.

**Movimiento interno (intra e inter-establecimiento):** una tropa, o parte de ella, se traslada entre lotes de un mismo establecimiento (ej. Calvet/Lote 3 → Calvet/Lote 5) o entre distintos establecimientos de Taguay (ej. Calvet/Lote 3 → El Trébol/Lote 2, poco frecuente pero contemplado) — **mismo tipo de evento en ambos casos**. No representa ingreso ni salida del stock general. Se conserva establecimiento/lote de origen y destino, fecha, cantidad de cabezas trasladadas y usuario. Tropa completa conserva continuidad; movimiento parcial aplica la regla de división.

**Egreso/salida:** tipos confirmados: venta a frigorífico, venta a consignatario, y muerte (cubierta por el evento de Mortandad). Las ventas se modelan como un evento de "salida" (movimiento de consumo/egreso) que **sí reduce el stock total**, a diferencia del movimiento interno. Venta parcial de una tropa sigue la misma regla de división. **Abierto: qué documentación concreta acompaña una venta (guía, DTE, factura) y si se adjunta en el sistema.**

## 9. Mortandad y Sanidad

**Mortandad:** evento histórico asociado a una Tropa, nunca una edición manual de la cantidad actual. Ejemplo: tropa de 100 novillos, mortandad de 2 → stock posterior 98; las 2 cabezas quedan explicadas por el evento, nunca se pisa `cantidad = 98` sin dejar rastro. Datos: Tropa, fecha de la muerte, cantidad de cabezas muertas, causa, observaciones, establecimiento y lote, usuario, fecha/hora de carga, adjunto opcional de foto/documentación. Impacta automáticamente el stock (lo reduce) como consecuencia del evento. Indicadores: cantidad de muertes, % de mortandad, por establecimiento/lote/categoría, causas, evolución por período. Carga: Campo en el momento, o Administración después con la fecha real.

**Sanidad y tratamientos:** hoy Taguay registra esto de forma manual y precaria; se diseñó según buena práctica, no replicando lo actual. Un evento sanitario puede aplicarse a la **tropa completa o solo a una cantidad determinada de cabezas**. Campos contemplados (`*` = tentativamente obligatorio, a confirmar en UX): fecha del evento*, tropa*, establecimiento y lote (derivados de la tropa), tipo de intervención*, cantidad de animales tratados*, producto/medicamento, principio activo, dosis y unidad, cantidad total utilizada, motivo/diagnóstico, vía de aplicación, responsable de la aplicación, veterinario (si corresponde — nuevo tipo de tercero), número de lote/partida del medicamento, vencimiento del producto, período de carencia/retiro y fecha hasta la cual existe carencia, costo del producto/tratamiento, próxima aplicación/control (alimenta alertas), observaciones, adjuntos, usuario y fecha/hora de carga.

**Prevención y alertas identificadas:** próxima vacunación; próximo tratamiento; vencimiento de medicamentos; finalización del período de carencia; tratamiento sanitario pendiente; aumento anormal de mortandad; reiteración de una misma causa sanitaria. Falta diseñar el motor/mecánica de alertas.

**Costos sanitarios:** la información sanitaria debe quedar preparada para conocer el costo sanitario por tropa, por cabeza, por establecimiento, por período y por kg producido.

**Propuesta de circuito sanitario "ideal" (a validar con Taguay, no es relevamiento de lo actual):**
1. Protocolo de ingreso: control sanitario básico y, si corresponde, vacunación/tratamiento de ingreso antes de integrar la tropa nueva al resto del rodeo.
2. Plan sanitario de rutina: vacunaciones periódicas según categoría y normativa vigente (en Argentina, por ejemplo la vacunación antiaftosa tiene calendario obligatorio fijado por SENASA), más desparasitaciones según época del año.
3. Tratamientos curativos: ante un problema puntual detectado en Campo, se aplica tratamiento y se registra motivo/diagnóstico.
4. Control de carencia antes de vender o faenar una tropa que recibió tratamiento.
5. Seguimiento y alertas (ver arriba).
6. Impacto en costo sanitario de la tropa.

**Abierto:** cómo funciona hoy en la práctica el circuito sanitario real de Taguay, para contrastar este modelo contra la realidad.

## 10. Alimentación (relevado en principio, falta cerrar nivel de detalle)

Corresponde incluirla. Se modela como el consumo de un **"producto"** (el alimento/ración), en línea con el concepto de `Producto` que ya existe para compras. El usuario sugirió un concepto análogo a la **"presentación"** que usa en otra empresa del grupo (industria alimenticia): cuánta materia prima/insumos/mano de obra entran en una unidad (ahí, un pallet). Aplicado a ganadería, esto sugeriría poder definir una "ración"/"dieta" como receta de insumos, y registrar su consumo por tropa/lote y período.

**Abierto (preguntas enviadas al usuario, sin responder todavía al momento de este corte):**
- Qué tipos de alimentación maneja Taguay hoy (pastoreo natural, balanceado/grano, rollos/fardos, silo, sales minerales) y si varía según establecimiento/categoría.
- Si necesita registrar cantidad exacta de alimento dado por tropa/lote/ocasión, o alcanza con un registro más simple.
- Si el alimento siempre se compra o también se produce internamente (ej. silo propio), y cómo valorizar en ese segundo caso.
- Si interesa calcular "conversión alimenticia" (kg de alimento por kg de peso ganado) a futuro.

## 11. Costos (el tema más abierto de todo el relevamiento)

El usuario maneja modelos de costeo en otras empresas del grupo, documentados aquí como **referencia**, no como definición para ganadería:

- **Modelo metalúrgico** (estructura padre-hijo): un ítem "madre" (producto fabricado) tiene "hijos" que son procesos; cada proceso tiene un costo por hora y esos costos se suman al ítem madre. Para ítems comprados, el costo se toma del valor de la última compra, y si hace mucho que no se compra, se hace un "movimiento de actualización de precio".
- **Modelo de la empresa de alimentos** ("presentación"): define cuánta materia prima, insumos y mano de obra entran en una unidad — similar en espíritu a una receta/fórmula de costeo.
- **El usuario aclaró explícitamente que no sabe cómo aplicar esto a la actividad ganadera.**

Se le propuso (sin confirmar todavía) pensar la **Tropa como "ítem madre"**: cada evento de su historial con costo asociado (compra de ingreso, sanidad, alimentación, y quizás estructura) le suma costo a lo largo de su vida, permitiendo sacar costo por cabeza o por kilo producido al final.

**Abierto (preguntas enviadas, sin responder todavía al momento de este corte):**
- Si le cierra ese enfoque (Tropa acumulando costo de sus eventos) o prefiere algo más simple (costos generales por establecimiento/período).
- Qué otros costos quiere poder calcular, más allá de sanitario y alimentación: compra de la hacienda misma, mano de obra de campo, flete/transporte, comisión de consignatario, costo de la tierra (propia/arrendada), gastos generales del establecimiento.
- Si reparten hoy costos de estructura entre agricultura y ganadería con algún criterio (por hectárea, por cabeza, por ingresos).
- Si los costos "comprados" (sanidad, alimento) se valorizan siempre a precio de última compra, como en el modelo metalúrgico.

## 12. Stock de hacienda (DEFINIDO)

El stock se maneja como un **saldo acumulado de movimientos con signo, por fecha** — el stock vigente a una fecha depende de todos los movimientos anteriores, no de un campo que se pisa. **Movimientos positivos:** nacimiento, ingresos (compra), altas manuales positivas (ajustes). **Movimientos negativos:** mortandad, egresos/ventas, bajas por ajuste de stock. Debe poder filtrarse por establecimiento, lote y categoría (combinables). Mismo patrón que los eventos de Tropa: cada evento es, en el fondo, un movimiento de stock con signo. Stock de hacienda es una **vista/cálculo derivado** del historial de eventos, no una tabla separada editable a mano.

## 13. Terceros (DEFINIDO)

Una sola tabla/catálogo por razón social (en línea con `Organizacion` existente), con clasificación de tipo: proveedor, cliente, transportista, frigorífico, consignatario, veterinario. Una misma razón social puede tener más de un tipo a la vez (ej. cliente y transportista).

## 14. Roles y permisos

**Campo debe acceder por establecimiento asignado** (confirmado) — no alcanza con "ver solo lo que yo cargué" (el criterio actual del sistema). Campo y Administración necesitan permiso de **escritura directa** sobre los eventos ganaderos (sin aprobación obligatoria). **Abierto:** terminar de mapear los roles concretos (Campo/Administración/Dirección) sobre el esquema actual (`admin`/`cliente` + permisos `ver_agricola`/`ver_ganadero`/`ver_comercial`).

## 15. Auditoría

Principio base: fecha efectiva vs. fecha de carga, usuario, origen de carga (ya cubierto en la sección 3). Además, **como mínimo se debe guardar quién creó y quién modificó** cada movimiento/registro. No se especificó si hace falta historial completo de valores anteriores (versionado campo a campo) o alcanza con saber quién fue el último que tocó cada registro — queda a definir si surge la necesidad.

## 16. Decisiones de reutilización — resumen

| Decisión | Estado |
|---|---|
| Terceros: reutilizar/extender `Organizacion` con tipo/clasificación | **DEFINIDO** |
| Compras: usar `Compra` (cabecera) + `SubCompra` (ítems), para hacienda y candidato para sanidad/alimento | **DEFINIDO** |
| Roles: Campo con scoping por establecimiento asignado | **DEFINIDO el criterio**; falta mapeo concreto de roles |
| ¿Ampliar `Categoria` para categorías de hacienda, o separar? | **Pendiente** |
| ¿`Hacienda` se transforma en el evento "Ingreso" de Tropa, o se crean entidades nuevas independientes? | **Pendiente** |

## 17. Indicadores y Dashboard de Dirección (deliberadamente al final)

Confirmado por el usuario que se deja para el final. Se sabe hasta ahora que debe incluir, como mínimo: indicadores de peso/GMD (sección 7), indicadores de mortandad (sección 9), costo sanitario por tropa/cabeza/establecimiento/período/kg producido (sección 9), y descargas a Excel. Falta relevar qué más necesita consultar/descargar Dirección en concreto.

## 18. Preguntas abiertas pendientes (continuar el relevamiento por acá)

- Qué documentación concreta acompaña una venta de hacienda (guía, DTE, factura) y si se adjunta en el sistema.
- Alimentación: tipos manejados hoy, nivel de detalle de registro, si se produce internamente, interés en "conversión alimenticia".
- Costos: si sirve el enfoque "Tropa como ítem madre acumulando costo", qué otros costos calcular, cómo reparten hoy estructura entre agro/ganadería, si todo "comprado" se valoriza a última compra.
- Mapeo concreto de roles (Campo/Administración/Dirección) sobre `admin`/`cliente` + permisos de área.
- ¿Ampliar `Categoria` o separar? ¿`Hacienda` se transforma o se crean entidades nuevas?
- Qué necesita consultar/descargar Dirección en indicadores y dashboard.

---

*Generado a partir de una sesión de diseño funcional con Claude. El documento vivo original (que puede tener actualizaciones posteriores a esta exportación) vive en el proyecto de Claude "AppGanaderia Taguay", doc `claude/diseno-funcional-appganaderia.md`.*

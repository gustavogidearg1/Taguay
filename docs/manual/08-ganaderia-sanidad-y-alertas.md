# Ganadería: sanidad y alertas

Esta parte del módulo responde a dos preguntas: **¿qué se le aplicó a cada tropa?** y **¿qué hay que atender ahora?** Se apoya en las tropas y el stock del capítulo 06.

**Quién lo usa:** los usuarios con rol **Ganadero** y el **Administrador**. Solo el Administrador carga productos y elimina tratamientos.

## 1. Cuatro conceptos

| Concepto | Qué es |
|---|---|
| **Tratamiento** | Lo que se le aplicó a una tropa: una vacuna, un antiparasitario o un medicamento. **No cambia el stock.** |
| **Carencia** | Los días que hay que esperar después de aplicar un producto para poder faenar o vender a frigorífico. Figura en el marbete del producto. |
| **Próxima aplicación** | Un recordatorio que se deja al cargar un tratamiento, como la segunda dosis de una vacuna o el próximo antiparasitario. |
| **Alerta** | Un aviso que el sistema calcula solo con lo que se fue cargando. No hace falta cargarla. |

## 2. Antes de empezar: el catálogo de productos (Administrador)

**ABM → Ganadería → Productos sanitarios.** El catálogo **arranca vacío**: hay que cargar los productos que se usan en el campo.

| Campo | Qué se anota |
|---|---|
| **Nombre** | Cómo se lo conoce. No puede repetirse. |
| **Principio activo** | Opcional. Ej.: ivermectina. |
| **Tipo** | Vacuna, antiparasitario, antibiótico, antiinflamatorio, vitaminas y minerales, u otro. |
| **Unidad y dosis sugerida** | Se completan solas al cargar un tratamiento. Igual se pueden cambiar. |
| **Días de carencia** | **Los del marbete.** Es el dato más importante: con él el sistema calcula hasta cuándo no se puede faenar. Si no tiene, se deja en 0. |

Un producto que ya se usó **no se puede eliminar**: se desactiva y deja de aparecer en las cargas.

## 3. Cargar un tratamiento

**Ganadería → Cargar movimiento → Sanidad.** También se llega con el botón **Cargar tratamiento** de la ficha de la tropa, de *Sanidad* o de *Alertas sanitarias*.

| Campo | Qué se anota |
|---|---|
| **Fecha** | El día en que se aplicó. |
| **Tropa** | La tropa tratada. |
| **Tipo de intervención** | Vacunación, desparasitación, tratamiento curativo, tratamiento preventivo, control sanitario (por ejemplo, un sangrado) u otro. |
| **Producto** | Obligatorio, salvo en *Control* y *Otro*. Al elegirlo se completan la unidad, la dosis y la carencia. |
| **Cabezas tratadas** | Vacío quiere decir toda la tropa. En un curativo suelen ser pocas. |
| **Dosis por cabeza** | El total (dosis × cabezas) se calcula solo. |
| **Vía** | Subcutánea, intramuscular, oral, pour‑on… |
| **Motivo o diagnóstico** | Obligatorio en los tratamientos curativos. |
| **Días de carencia** | Vienen del producto. Debajo se ve hasta qué fecha queda la tropa en carencia. |
| **Próxima aplicación** | Opcional: la fecha y qué hay que hacer ese día. |

En la sección plegable **Responsable, veterinario, medicamento y costo** se puede anotar quién aplicó, el veterinario, el lote y el vencimiento del medicamento, y el costo. Todo es opcional, pero el **costo** permite ver cuánto se gastó en sanidad por tropa.

### Reglas

- No se pueden tratar más cabezas que las que tenía la tropa ese día.
- La tropa tenía que tener hacienda en la fecha del tratamiento.
- La próxima aplicación tiene que ser posterior a la fecha del tratamiento.

## 4. La carencia en una venta

Si se carga una **Salida** a frigorífico o para consumo propio de una tropa que está en carencia, el formulario **avisa y pide confirmar**. Sin la confirmación no se guarda.

Si se confirma, la salida se registra igual y queda anotado en su observación que se cargó con la carencia vigente. Las ventas a consignatario y las devoluciones de hotelería no piden confirmación.

**Las tropas divididas heredan la carencia.** Si una tropa se separó de otra, también se tienen en cuenta los tratamientos que recibió antes de separarse.

## 5. Las próximas aplicaciones

Una próxima aplicación queda **hecha sola** cuando se carga otro tratamiento en la misma tropa, **del mismo tipo y con el mismo producto**. Ejemplo: se carga la segunda dosis de la vacuna y la primera queda *Hecha*. Un tratamiento curativo con el mismo producto no da por hecha una desparasitación de rutina.

Si ya no hace falta, se **descarta** con el botón de la campana tachada (en la ficha) o con **Descartar** (en las alertas).

## 6. Alertas sanitarias

**Ganadería → Alertas sanitarias.** El número rojo junto a *Ganadería*, en el menú, cuenta las alertas de los dos primeros grupos.

| Grupo | Qué aparece |
|---|---|
| **Requieren atención ya** (rojo) | Próximas aplicaciones **vencidas**. Mortandad de **2 % o más** de la tropa en los últimos 30 días. |
| **Para revisar** (amarillo) | Próximas aplicaciones de los **próximos 7 días**. Mortandad de 1 % o más (con al menos 2 muertes). Una **causa de muerte repetida** 3 veces o más en un establecimiento en 30 días. Un **medicamento aplicado vencido**. |
| **Tropas en carencia** (azul) | Informativo: hasta cuándo no se pueden faenar. No suma al número del menú. |

Las alertas no se cargan ni se borran a mano: desaparecen cuando se resuelve lo que las provoca.

## 7. En la ficha de la tropa

La sección **Sanidad** de la ficha muestra:

- El aviso de **carencia**, si la tiene. También aparece una insignia junto al código de la tropa.
- El **costo sanitario**: el total y por cabeza actual.
- Todos los tratamientos, con su carencia y el estado de la próxima aplicación (*Pendiente*, *Hecha* o *Descartada*).

## 8. Sanidad (el listado)

**Ganadería → Sanidad** muestra todos los tratamientos, con filtros por fecha, establecimiento y tipo de intervención, y el costo total de lo filtrado. El botón **Excel** los descarga para analizar o llevar a Power BI.

## 9. Corregir un tratamiento (solo Administrador)

Un tratamiento mal cargado **se corrige** con el botón del lápiz, en la sección **Sanidad** de la ficha de la tropa o en **Ganadería → Sanidad**. El botón solo lo ve el **Administrador**.

Se puede cambiar todo menos la tropa: fecha, tipo, producto, cabezas, dosis, carencia, próxima aplicación, veterinario, lote, costo y observación. Al guardar:

- Se recalcula la **fecha de carencia**. Por ejemplo: si la fecha estaba mal, la carencia se corre con ella.
- Se recalculan las **próximas aplicaciones** de la tropa: una próxima que este tratamiento daba por cumplida puede volver a quedar pendiente, y al revés.
- Si se borra la próxima aplicación, deja de figurar en las alertas. Si se cambia su fecha, vuelve a quedar **pendiente**.
- En la ficha queda la línea *Corrigió …* con el nombre de quien lo corrigió y la fecha.

Si el tratamiento se cargó en **otra tropa**, hay que eliminarlo (botón rojo) y cargarlo de nuevo en la correcta. Como no afecta el stock, se puede eliminar aunque haya movimientos posteriores.

# Research: Fase de Planificación y líneas base (spec 006)

Decisiones de la spec 006. Modo autónomo autorizado por Valentina: en cada duda se adoptó la opción recomendada, salvo que contradijera `prompt.md`, la constitución o un contrato de la 003 (en ese caso se habría parado a preguntar; no hizo falta). D-01 a D-05 son las respuestas de `/speckit-clarify` (sección "Clarifications" de la spec); D-06 en adelante son decisiones de `/speckit-plan`.

## Decisiones de la aclaración (`/speckit-clarify`)

### D-01. Qué se congela al aprobar y sin retirada de la aprobación
- **Decisión:** al aprobar se congelan el alcance, el cronograma, el presupuesto, el enfoque y los criterios de calidad y de aceptación. La aprobación no se retira. El equipo, la RACI, los riesgos y las comunicaciones siguen editables en cualquier fase mientras el proyecto no esté cerrado.
- **Justificación:** principio III (las líneas base solo cambian con solicitudes de cambio aprobadas) y `plan.md` §4 ("después de aprobadas, las líneas base no se pueden editar directamente"). La 008 admite solicitudes de cambio en cuanto hay líneas base (`ReglasControl::lineasBase()`), también en Planificación. El PMBOK 7 trata el equipo, los riesgos y la participación de los interesados como dominios continuos.
- **Alternativas descartadas:** retirar la aprobación como el acta de la 004 (borraría o invalidaría la versión 1 de las líneas base: contradice el principio III); congelar también riesgos y comunicaciones (el registro de riesgos se actualiza en la 008 y las comunicaciones evolucionan con los interesados).

### D-02. Matriz RACI: filas de primer nivel, un Aprobador y al menos un Responsable
- **Decisión:** filas = elementos de nivel 1 del alcance; columnas = miembros del equipo (sin fecha de baja, más los dados de baja que ya tengan un rol). Completa cuando cada fila tiene exactamente un `A` y al menos un `R`. Como máximo un `A` por fila (validación).
- **Justificación:** regla clásica de la RACI ("un solo responsable de rendir cuentas"); los datos de demostración de la 003 (`ConstructorDemostracion::raci()`) asignan roles a los elementos raíz.
- **Alternativas descartadas:** todas las hojas (paquetes e historias): tabla enorme y poco usable en tableta.

### D-03. Nivel de severidad del riesgo
- **Decisión:** `alta` 15-25, `media` 8-14, `baja` 1-7. Enum `NivelRiesgo` del área (no del contrato).
- **Justificación:** el umbral alto coincide con el de los contratos de la 003 (`indicadores.md`: riesgo alto = severidad ≥ 15) y la 008 (`FuenteIndicadores::SEVERIDAD_ALTA`). Media desde 8 (por ejemplo 2 × 4).
- **Alternativas descartadas:** alta desde 10 (contradice el indicador de riesgos altos abiertos).

### D-04. Valor planificado frente al BAC
- **Decisión:** el gerente escribe el valor planificado de cada actividad (campo del contrato). Las pantallas muestran la diferencia con el BAC y la aprobación exige que sean iguales.
- **Justificación:** la 008 calcula el PV con el `valor_planificado_centavos` de la línea base de cronograma y el BAC con `total_centavos` de la de costo (`CalculoValorGanado`): si no coinciden, el PV nunca llega al BAC y el SPI final no es 1. Los datos de demostración ya cumplen la igualdad (PRY-002: 9.000.000 en las dos).
- **Alternativas descartadas:** calcular el valor planificado como la suma de las partidas asociadas a la actividad (los datos de demostración tienen las partidas sin actividad y obligaría a asociarlas todas); no comprobar nada (EVM incoherente).

### D-05. Quién aprueba y qué se guarda
- **Decisión:** aprueba el gerente asignado con una confirmación (`x-ui.confirmacion`, modo página). Se guarda `aprobado_en`/`aprobado_por` en el plan y `aprobada_en`/`aprobada_por` en cada línea base, con `EntregablesDeFase::actor()`. La aprobación formal del sponsor o comité se registra en el paso a Ejecución (motor de la 003).
- **Justificación:** el contrato de la 003 guarda una persona usuaria `{id, nombre}` (no un nombre libre ni un rol); el motor de fases ya pide fecha, nombre, rol y comentario de quien aprueba el paso.

## Decisiones del plan (`/speckit-plan`)

### D-06. Autorización: Gates de proyecto de la 002, sin Policy propia
- **Decisión:** igual que la 004 (D-06 de la 004): los controladores autorizan con `Gate::authorize('proyecto.ver'|'proyecto.gestionar', $proyecto)`. Un gerente ajeno recibe 404 y queda en la bitácora (`acceso.denegado`); el Superadmin recibe 403 con el mensaje de solo lectura al gestionar. Cada registro hijo se busca **dentro** del proyecto de la ruta (`where('proyecto_id', …)->findOrFail()`): un id de otro proyecto da 404.
- **Justificación:** `docs/contratos.md` §1. Una Policy de área obligaría a registrarla en `AppServiceProvider` (archivo de la 001) sin añadir reglas: las reglas de fase son del ciclo de vida y van en el servicio (D-07).

### D-07. Reglas del ciclo de vida: `ReglasPlanificacion`
- **Decisión:** `App\Services\Planificacion\ReglasPlanificacion` devuelve el **impedimento** (texto o `null`) de dos grupos:
  - `paraPlan($proyecto)` (enfoque, alcance, cronograma, presupuesto, criterios): proyecto cerrado; fase distinta de Planificación; planificación aprobada.
  - `paraVivo($proyecto)` (equipo, RACI, riesgos, comunicaciones): proyecto cerrado.
  Los controladores redirigen al listado con el motivo; las vistas ocultan las acciones; los servicios lo vuelven a comprobar **dentro** de la transacción con el proyecto releído y lanzan `ValidationException` (campo `planificacion`), como `ReglasControl::cambiar()` de la 008.
- **Justificación:** una sola fuente de la regla, probada con tests unitarios; mismo patrón que la 004 y la 008 (heurística de Nielsen n.º 4).

### D-08. Transacciones, auditoría y entregables: `EntregablesPlanificacion::sincronizar()`
- **Decisión:** cada acción abre **una** transacción de MongoDB (`ReglasPlanificacion::cambiar($proyectoId, $grupo, fn)`) y dentro hace: releer el proyecto, comprobar el impedimento, el cambio, `Auditoria::registrar()` con `proyectoId`, y al final `EntregablesPlanificacion::sincronizar($proyecto)`.
  - `sincronizar()` evalúa las reglas de los ocho entregables previos (FR-003) y llama a `EntregablesDeFase::completar()` si se cumple o `reabrir()` si no. Ambos son idempotentes y solo escriben en la bitácora si cambia el estado, así que basta con llamarlo después de cualquier cambio (también los de la RACI que dependen del alcance). El de las líneas base solo lo completa la aprobación.
  - Comentario y referencia del entregable: un resumen ("3 elementos del alcance", "R-01 a R-04"…) y `ReferenciaEntregable('Plan del proyecto' | …, id, texto)`.
- **Códigos de la bitácora** (prefijo del área): `planificacion.enfoque.guardado`, `planificacion.miembro.{creado,editado,eliminado}`, `planificacion.elemento.{creado,editado,eliminado}`, `planificacion.actividad.{creada,editada,eliminada}`, `planificacion.partida.{creada,editada,eliminada}`, `planificacion.raci.actualizada`, `planificacion.riesgo.{creado,editado,eliminado}`, `planificacion.comunicacion.{creada,editada,eliminada}`, `planificacion.criterio.{creado,editado,eliminado}` (con `datos.tipo` = calidad | aceptacion), `planificacion.lineas_base.aprobadas`. Cambios con `Cambios::entre()`/`Cambios::delModelo()`; una edición sin cambios no escribe.
- **Justificación:** FR-002, FR-003 y la regla de `AGENTS.md` ("dentro de la misma transacción que el cambio"). Un único punto de sincronización evita olvidar un entregable (por ejemplo, la RACI que se reabre al añadir un elemento de primer nivel).
- **Alternativa descartada:** completar cada entregable solo desde su servicio (la RACI depende del alcance y del equipo: habría que repetir la regla en tres sitios).

### D-09. Concurrencia
- **Decisión:** la **aprobación** es una actualización condicional del plan (`where _id = X and aprobado_en = null`); si no modifica nada, la planificación ya estaba aprobada y se responde con el aviso (FR-027). Además, el índice único `lineas_base_version_unique` de la 003 impide dos versiones 1 del mismo tipo. Una colisión de escritura de MongoDB entre dos transacciones se traduce en el mismo aviso tras releer. El **código del riesgo** se calcula como el siguiente al mayor del proyecto; si el índice único `riesgos_codigo_unique` rechaza el alta (dos altas a la vez), se reintenta una vez con el siguiente. El resto de ediciones: gana la última (la bitácora guarda ambas).
- **Punto de prueba:** `AprobacionPlanificacion::antesDeMarcar()` es un método protegido vacío que solo sobrescribe un test para simular otra aprobación que se adelanta entre la comprobación y la actualización condicional. No cambia nada en la aplicación.
- **Riesgo residual aceptado:** igual que en la 004 (D-09), una ventana de milisegundos entre el cambio de fase del motor y una edición de la 006; el proyecto se relee dentro de la transacción, lo que la reduce al mínimo sin escribir en el documento del proyecto (contrato de la 003).

### D-10. Fechas
- **Decisión:** las fechas planificadas (`inicio_planificado`, `fin_planificado`, `fecha_alta`, `fecha_baja`) son días del calendario (D-09 de la 003). Se reutiliza `App\Services\Inicio\FechasInicio` (spec 004, de la misma responsable): `diaDelCalendario()` para guardar el día escrito a medianoche UTC y `diaVisible()` para mostrarlo con `x-ui.fecha formato="fecha"` sin que se vea el día anterior. Los momentos (`aprobado_en`, `aprobada_en`) se guardan con `now()` y se muestran con `x-ui.fecha` normal. Las fechas de las líneas base se guardan como `AAAA-MM-DD` (convención de subdocumentos de la 003, igual que la 008).
- **Justificación:** el mismo problema de `x-ui.fecha` con los días del calendario que documenta la 004 (D-11); reutilizar evita duplicar código (Sonar) y deja un solo punto que cambiar cuando exista el modo "día" del sistema de diseño.

### D-11. Importes
- **Decisión:** campos de texto con `inputmode="decimal"` y la ayuda "Usa coma para los decimales: 45000,50", como en la 004. `App\Services\Planificacion\Importe` acepta además el cero (costo por hora y valor planificado pueden ser 0) y delega en `App\Services\Inicio\ImporteEnTexto` (formato, máximo y conversión a centavos sin `float`). Se muestran con `App\Support\Dinero::formatear()`.

### D-12. Reglas del alcance: `ArbolAlcance`
- **Decisión:** clase pura que valida, sobre los elementos del proyecto en memoria: tipos permitidos por enfoque (predictivo: entregable/paquete; ágil: épica/historia; híbrido: los cuatro), padres que admiten hijos (no paquetes ni historias), nivel ≤ 4, sin ciclos (el padre no puede ser el propio elemento ni un descendiente), y construye el árbol ordenado (`orden`, después `codigo`) con la suma de puntos de las épicas. Código único por proyecto comprobado en el Form Request y en el servicio.
- **Justificación:** reglas probables con tests unitarios sin base de datos; los elementos de un proyecto son decenas.
- **Nivel de los hijos al mover un elemento:** al cambiar el padre se recalcula el nivel del elemento y de todos sus descendientes en la misma transacción.
- **Mover un elemento de primer nivel con roles RACI** (añadido en la implementación): no se permite meterlo dentro de otro elemento mientras tenga roles RACI, porque la matriz solo tiene filas de primer nivel (D-02) y esas asignaciones quedarían ocultas sin borrarse. El formulario explica que hay que quitar antes los roles.

### D-13. Reglas del cronograma: `ReglasDependencias`
- **Decisión:** clase pura que recibe las actividades (id, inicio, fin, dependencias) y comprueba: predecesora del mismo proyecto, distinta de la actividad, sin ciclos (búsqueda en profundidad sobre el grafo con la actividad editada) y fechas respetadas según el tipo y el desfase (FR-013). Al guardar una actividad se comprueban **sus** dependencias (error en el campo `dependencias`); la aprobación comprueba **todas** (porque mover una predecesora puede romper a sus sucesoras), y el Gantt marca en texto las que no se respetan.
- **Justificación:** FR-013 y FR-025; un fin a inicio con desfase 0 permite empezar el mismo día en que termina la predecesora, como en los datos de demostración (hito el mismo día que la última actividad).
- **Formulario sin JavaScript:** filas fijas de dependencia (predecesora, tipo, desfase): las existentes más una vacía, como mínimo 3 y como máximo 10.

### D-14. Vista de Gantt accesible sin dependencias
- **Decisión:** `x-ui.tabla` con una fila por actividad (orden de inicio): nombre (`<th scope="row">`), elemento, inicio, fin, duración en días, predecesoras en texto, valor planificado y una columna "Línea de tiempo" con la barra. La barra es un `<div aria-hidden="true">` con una pista `bg-superficie-alterna` y un tramo `bg-primario` (hito: un rombo `◆` con `text-primario`) posicionados con `style="margin-inline-start: X%; inline-size: Y%"` (solo posición y tamaño, ningún color: lo permite `calidad:verificar-estilos`). La cabecera de la columna lleva el rango de fechas y las marcas de los meses en texto. Toda la información de la barra está en las otras columnas; el título de la tabla dice cuántas actividades e hitos hay y el rango. Debajo, avisos de dependencias que no se respetan y de valor planificado ≠ BAC. `PlanoGantt` (clase pura) calcula la escala y los porcentajes.
- **Justificación:** FR-014 y WCAG 2.2 AA (1.3.1, 1.4.1, 1.4.11, 1.4.10: la tabla se desplaza dentro de su región en tableta). Diseño congelado: no se crea componente; se usan tokens y utilidades de maquetación, como la matriz de la 004 (D-13 de la 004).
- **Alternativas descartadas:** Chart.js (la dependencia es de la 005, un Gantt no es un tipo nativo y el resultado sería un `<canvas>` sin estructura accesible); un componente `x-ui.gantt` (PR del sistema de diseño, congelado).

### D-15. Matriz RACI accesible
- **Decisión:** `x-ui.tabla` con los elementos de primer nivel en filas (`<th scope="row">` con código y nombre) y los miembros en columnas (`<th scope="col">` con nombre y rol); cada celda dice la letra y el nombre del rol ("A · Aprobador") o "—" con el texto oculto "Sin rol"; última columna con el estado de la fila ("Completa" o "Falta el Aprobador"/"Falta un Responsable") con `x-ui.insignia` y el enlace "Editar roles<span class="sr-only"> de {elemento}</span>". Leyenda de los cuatro roles en un `x-ui.datos`. El formulario de una fila tiene un `x-formulario.seleccion` por miembro (opciones R/A/C/I y "Sin rol").
- **Justificación:** FR-019; tabla de datos con cabeceras de fila y columna (WCAG 1.3.1).

### D-16. Audiencia de las comunicaciones: grupo de casillas
- **Decisión:** el sistema de diseño no tiene un grupo de casillas. Se usa un parcial del área, `planificacion/partes/casillas.blade.php`, con el mismo marcado que `portafolio/entregables/_dominios` (D-29 de la 003) y `control/partes/casillas` (008): `fieldset`, `legend`, ayuda, error en línea y foco con el token `foco`. Se sustituirá cuando el sistema de diseño tenga el componente.
- **Alternativas descartadas:** incluir `control.partes.casillas` (archivo de otra spec: un cambio suyo rompería la 006); `x-formulario.seleccion multiple` (peor con teclado y en móvil).

### D-17. Pantallas y navegación
- **Decisión:** rutas bajo `/proyectos/{proyecto}/planificacion…` (`routes/web/planificacion.php`, grupo `interno`; ver [contracts/rutas-http.md](contracts/rutas-http.md)). Una pantalla de **resumen** (`planificacion.resumen`) con los entregables de la fase de Planificación (los nueve del catálogo y los manuales activos del Superadmin) con su estado y motivo, el estado de la aprobación y enlaces a cada pantalla. Todas las pantallas usan el parcial `planificacion.partes.pagina` (indicador del ciclo de vida, migas `Portafolio › {proyecto} › Planificación › …`, resumen de errores, navegación de la fase y aviso de solo lectura con el motivo). La eliminación se confirma con `x-ui.confirmacion` en modo **diálogo** dentro de la pantalla de edición (un solo diálogo por página).
- **Detalle del proyecto (FR-032):** `resources/views/planificacion/partes/enlaces-proyecto.blade.php` (docs/contratos.md §8) con una tarjeta "Planificación" (`@can('proyecto.ver')`): "N de 9 entregables completos" o "Líneas base aprobadas el …". No se toca `detalle.blade.php`.
- **Tras la aprobación (FR-028):** aviso con enlaces a `control.cambios.index` y `control.lineas-base.index` (rutas de la 008, ya en `main`).

### D-18. Listados
- **Decisión:** los listados de la 006 (equipo, alcance, actividades, partidas, riesgos, comunicaciones, criterios) se muestran completos con su recuento: un proyecto tiene decenas de cada cosa y el Gantt, el árbol y los totales del presupuesto necesitan verlos enteros. FR-034 lo admite. Cada uno con su estado vacío.

### D-19. Eliminaciones con referencias
- **Decisión:** antes de eliminar se comprueba en el servicio (y la vista oculta el botón con el motivo):
  - Miembro: actividades (`responsable_miembro_id`), riesgos, comunicaciones, asignaciones RACI, tareas (`responsable_miembro_id`), registros de horas (`miembro_id`), incidentes.
  - Elemento: hijos, actividades, asignaciones RACI, tareas, entregables al cliente (`elemento_alcance_id`).
  - Actividad: sucesoras (dependencias de otras actividades), partidas, tareas.
  - Riesgo: con seguimientos o en un estado distinto de Identificado.
  - Partidas, comunicaciones y criterios: sin restricciones (no los referencia nadie).
- **Justificación:** FR-006, FR-010, FR-015, FR-022; las colecciones de la 007 y la 008 se leen sin modificarlas.

### D-20. Criterios de calidad y de aceptación en el plan
- **Decisión:** se guardan en las listas embebidas `criterios_calidad` y `criterios_aceptacion` del plan (contrato de la 003). Se editan uno a uno por su posición (`/criterios/{tipo}/{indice}`); el formulario envía además el texto actual como comprobación (`original`) y, si no coincide con el de esa posición (otra pestaña lo cambió), se avisa en lugar de editar o borrar el que no era.
- **Justificación:** el contrato no da id a los criterios; la comprobación evita borrar el criterio equivocado.

### D-21. Contenido de las líneas base (versión 1)
- **Decisión:** exactamente la forma del contrato de la 003 (data-model → `lineas_base`), la misma que leen la 008 (`AplicacionCambio`, `CalculoValorGanado`) y los datos de demostración:
  - alcance: `{elementos: [{id, codigo, nombre, tipo}]}` (todos los elementos, en el orden del árbol);
  - cronograma: `{actividades: [{id, nombre, inicio, fin, es_hito, valor_planificado_centavos}]}` (en orden de inicio);
  - costo: `{partidas: [{id, categoria, descripcion, monto_centavos, es_reserva}], total_centavos}` con `total_centavos` = BAC (sin la reserva).
  `version` = 1, `vigente` = true, `solicitud_cambio_id` = null, `motivo` = null.

### D-22. Sin datos de demostración nuevos ni dependencias
- **Decisión:** la 006 no añade seeders (PRY-002 ya está en Planificación con todo aprobado; los demás tienen planificación coherente) ni paquetes de Composer o npm. Para la verificación manual se crea un proyecto de prueba (como PRY-901 en la 004).

### D-23. Validación y textos
- **Decisión:** Form Requests en `app/Http/Requests/Planificacion/` con `attributes()` en español; mensajes estándar de `lang/es/` (de la 002, sin cambiarlos); los propios en `messages()` o en el servicio. Las reglas que dependen de otros datos del proyecto (código único, padre válido, dependencias, miembro del proyecto, interesados del proyecto, un solo Aprobador) las comprueba el servicio y se devuelven como errores del campo.

## Verificación automatizada del quickstart (T090, 08/12/2026)

Los escenarios del [quickstart](quickstart.md) se ejecutaron con **Playwright 1.65.2** (Chromium de la imagen `mcr.microsoft.com/playwright:v1.65.2-noble`, con la red del host contra `http://localhost:8081`, sin añadir dependencias al proyecto) sobre la app local con los datos de demostración. **No los recorrió una persona.** Todo lo que guarda datos se hizo en **PRY-906**, un proyecto de prueba en Planificación (gerente Carlos Ruiz) con el acta aprobada y dos interesados, creado con las factories de la 003. PRY-002 y PRY-003 solo se abrieron con GET (más el POST a mano del Superadmin, que dio 403); al final se comprobó en la base de datos que no cambiaron (PRY-002: 3 riesgos, 3 líneas base, ninguna entrada `planificacion.*`; PRY-003: 4 riesgos, 3 líneas base, ninguna entrada `planificacion.*`).

Resultado: **56 comprobaciones, todas correctas.**

| # | Escenario | Resultado |
|---|---|---|
| 1 | Detalle de PRY-906: sección "Accesos del proyecto" con la tarjeta "Planificación" que lleva al resumen; el resumen dice "0 de 9 entregables…" con el motivo de cada uno | ✅ 5/5 |
| 2 | Enfoque vacío: errores en línea y foco en el resumen de errores; "Predictivo" con justificación: aviso y entregable "Completo" | ✅ 4/4 |
| 3 | Equipo: dedicación 120 da error; después 2 miembros; "$ 25,50" y 01/03/2027 tal como se escribieron | ✅ 3/3 |
| 4 | Alcance: el enfoque predictivo no ofrece "Épica"; "1 Portal de becas" y "1.1 Formularios" en listas anidadas con su nivel; colgar un elemento del paquete (valor forzado en el formulario) da error; entregable "Completo" | ✅ 4/4 |
| 5 | Cronograma: sin hito sigue pendiente; con el hito, el Gantt resume "3 actividades, 1 hito, del 01/03/2027 al 09/04/2027", dos barras y el rombo ◆, predecesoras en texto; mover "Desarrollo" antes del fin de "Análisis" da el error de dependencia; entregable "Completo" | ✅ 6/6 |
| 6 | Presupuesto: BAC $ 31.000,00, reserva $ 3.000,00, total $ 34.000,00, $ 4.000,00 por encima del acta y aviso "faltan $ 1.000,00 por repartir" (la partida de software se registró a propósito con 6.000,00) | ✅ 3/3 |
| 7 | RACI: dos Aprobadores dan error y **el formulario conserva lo elegido**; con A y R la fila queda "Completa" y el entregable también | ✅ 3/3 |
| 8 | Riesgo P4 × I5: "R-01", severidad 20, "Alta"; entregable "Completo" | ✅ 2/2 |
| 9 | Comunicación a los dos interesados: audiencia por nombre, entregable "Completo"; en Inicio, Rosa Vega ya no se puede eliminar ("forma parte de la audiencia de 1 comunicación del plan") | ✅ 3/3 |
| 10 | Un criterio de calidad y uno de aceptación: entregable "Completo" | ✅ 1/1 |
| 11 | Aprobación: "5 de 6 comprobaciones correctas" con el motivo del BAC y sin botón de confirmar; tras corregir la partida a 5.000,00, la confirmación pone el foco en "Cancelar"; al confirmar, el resumen dice "Líneas base aprobadas" y "9 de 9"; el historial de la 008 muestra las tres líneas base | ✅ 4/4 |
| 12 | Tras aprobar: el Gantt no ofrece "Editar", avisa de que solo cambia con una solicitud de cambio aprobada y enlaza con las solicitudes de cambio | ✅ 3/3 |
| 13 | Detalle de PRY-906: "Pasar a Ejecución" disponible y la tarjeta "Líneas base aprobadas el …" | ✅ 1/1 |
| 14 | Bitácora (Superadmin) filtrada por acción: "Aprobación de la planificación", "Alta de un riesgo" y "Roles RACI…" de Carlos Ruiz | ✅ 3/3 |
| 15 | Ana Torres (otro gerente) en 4 pantallas de PRY-906: 404 | ✅ 4/4 |
| 16 | Superadmin en 4 pantallas de PRY-002: sin enlaces "Editar"; un POST a mano da 403 con el mensaje de solo lectura | ✅ 5/5 |
| 17 | PRY-003 (Ejecución): alcance en "Solo lectura"; riesgos con "Registrar un riesgo" | ✅ 2/2 |

**Segunda ejecución (08/12/2026, 12:30 UTC), tras traer `main` con la spec 011 y reconstruir la imagen de la app:** los mismos escenarios sobre un proyecto de prueba nuevo, **PRY-909**, más 14 comprobaciones del Superadmin (`pmo@pmbok.local`) sobre ese proyecto. Las 10 pantallas de la planificación responden 200 sin enlaces ni botones de acción; el alta de miembro, el alta de riesgo y la aprobación responden 403; un POST a mano de un miembro responde 403. Resultado: **70 comprobaciones, todas correctas**; SC-001 en 28,2 s de ejecución automatizada. El análisis de accesibilidad y el recorrido con el teclado dieron el mismo resultado que la primera vez (0 violaciones en 264 análisis).

**Problema encontrado y corregido durante la verificación:** en la primera ejecución, al volver al formulario de la RACI tras el error de "dos Aprobadores", los roles elegidos se perdían: los controles con corchetes (`roles[…]`) no recuperan `old()` solos. La vista ahora pasa `old('roles.{id}')` (como ya hacían las dependencias del cronograma) y `RaciHttpTest` lo comprueba.

**Tiempo de SC-001: es de la ejecución automatizada, no de una persona.** Escenarios 2 a 11 (planificación mínima completa y aprobada, con dos errores provocados): **23,5 s** (límite: 30 min). Solo demuestra que el flujo se completa sin pasos de más; no mide cuánto tarda una persona en pensar y escribir.

Los formularios con errores se enviaron con la validación del navegador desactivada (`novalidate`), para llegar a la validación del servidor.

## Verificación automática de accesibilidad (T091, 08/12/2026)

Toda la T091 se hizo de forma automatizada con Playwright 1.65.2 y **axe-core 4.14.1**. No se usó un lector de pantalla real: la estructura que anuncia (títulos, listas anidadas, cabeceras de tabla, nombres accesibles y relaciones de los errores) la comprueban axe y los tests HTTP.

**Cómo se hizo:** reglas WCAG 2.0, 2.1 y 2.2 A y AA (`wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa`, `wcag22aa`); 8 combinaciones por pantalla (modo claro y oscuro emulando `prefers-color-scheme`, 1440 y 768 px, con y sin `prefers-reduced-motion: reduce`), sin recargar la página entre combinaciones para conservar los errores de validación; zoom al 200 % con una ventana de la mitad de píxeles CSS (720 y 384) comparando `scrollWidth` con `clientWidth`. Proyectos de prueba: PRY-907 (vacío), PRY-908 (planificación completa sin aprobar) y PRY-906 (aprobado).

**Resultado: 33 pantallas, 264 análisis, 0 violaciones.**

| Pantallas | Violaciones (8 combinaciones) |
|---|---|
| Estados vacíos (PRY-907): resumen, equipo, alcance sin enfoque, cronograma, presupuesto, RACI sin elementos ni equipo, riesgos, comunicaciones sin interesados, criterios sin enfoque | 0 |
| Formularios (PRY-907/908): enfoque (y con errores), alta de miembro, elemento, actividad, partida, riesgo, comunicación y criterio **con errores** (3 a 15 campos con `aria-invalid`), RACI con dos Aprobadores, edición de una actividad con el diálogo de eliminar | 0 |
| Aprobación con la confirmación (PRY-908) | 0 |
| Pantallas en lectura (PRY-906, aprobado): resumen, enfoque, equipo, árbol del alcance, Gantt, presupuesto, matriz RACI, riesgos, comunicaciones, criterios | 0 |
| Detalle del proyecto con "Accesos del proyecto" (PRY-908) | 0 |

**"A revisar" de axe (1416 nodos):** como en la 004, son casos en los que axe no puede calcular el contraste: fondos degradados de las cabeceras de tabla y de los botones del sistema de diseño (su PR comprobó AA en todo el recorrido del degradado) y la flecha decorativa del resumen de errores. Ninguno es de un color de la 006: las vistas solo usan tokens (`composer estilos` correcto).

**Zoom al 200 %:** sin scroll horizontal en ninguna pantalla de la 006 (las tablas anchas, como el Gantt y la RACI, se desplazan dentro de su región enfocable). Solo el **detalle del proyecto** se desborda a 768 px al 200 % (588 px en 384): es el problema ya conocido de la insignia de `_fase-actual.blade.php` (spec 003) que documentó la 004; la tarjeta "Planificación" no se desborda. No es de la 006 y no se toca.

### Recorrido con el teclado (T091)

Playwright pulsando Tab y Mayús+Tab, con la sesión de Carlos Ruiz, a 1440 y 768 px y en modo claro y oscuro: 16 recorridos.

| Pantalla | Paradas de Tab | "Saltar al contenido" primero | Mayús+Tab recorre el mismo camino al revés (sin trampas) | Foco visible (contorno de 3 px del token `foco`) | Sin `tabindex` positivo |
|---|---|---|---|---|---|
| Gantt (PRY-906) | 27 | sí | sí | sí | sí |
| Matriz RACI (PRY-908) | 26 | sí | sí | sí | sí |
| Árbol del alcance (PRY-908) | 28 | sí | sí | sí | sí |
| Formulario de actividad (PRY-908) | 41 | sí | sí | sí, ver nota | sí |

- **Campos de fecha:** en esta versión de Chromium, un `input[type=date]` recibe cuatro Tab: día, mes, año (con el contorno del token `foco`) y el botón nativo del calendario, que está dentro del shadow DOM del navegador. En esa cuarta parada el campo no está en `:focus-visible` y su estilo calculado no tiene contorno, pero la captura muestra el anillo nativo del navegador alrededor del icono. Es el componente `x-formulario.fecha` del sistema de diseño (el mismo que usa la 004), no algo de la 006.
- Las tablas (`x-ui.tabla`) son una parada propia (región desplazable con `tabindex="0"`), así se pueden desplazar con el teclado en tableta.

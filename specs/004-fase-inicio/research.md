# Research: Fase de Inicio (spec 004)

Decisiones de la spec 004. Modo autónomo autorizado por Valentina: en cada duda se adoptó la opción recomendada, salvo que contradijera `prompt.md` o la constitución. D-01 a D-05 son las respuestas de `/speckit-clarify` (sección "Clarifications" de la spec); D-06 en adelante son decisiones de `/speckit-plan`.

## Decisiones de la aclaración (`/speckit-clarify`)

### D-01. Quién aprueba el acta: el sponsor registrado en el acta
- **Decisión:** la aprobación la registra el gerente asignado con la **fecha** (no posterior a hoy) y un **comentario**. El **nombre** y el **rol** de quien aprobó son los del sponsor del acta (`patrocinador.nombre` y `patrocinador.cargo`): el formulario los muestra sin poder cambiarlos. Se guardan en el subdocumento `aprobacion` del contrato de la 003 tal como está: `aprobada_por` = nombre del sponsor, `aprobada_en` = fecha, `comentario`, `registrada_por` = `{id, nombre}` del gerente. El rol (cargo del sponsor) se lee de `patrocinador.cargo`, que no puede cambiar mientras el acta está aprobada (D-02), y se copia también en los `datos` de la entrada de la bitácora.
- **Justificación:** `prompt.md` §3 pide "aprobación del sponsor"; fijar a quien aprueba evita un acta "aprobada" por otra persona. El modelo `ActaConstitucion` no tiene un campo de rol en `aprobacion`: con esta decisión **no hace falta cambiar el contrato** (`docs/contratos.md`: los modelos no se cambian en la Ola 2).
- **Alternativas descartadas:** nombre y rol libres (permitiría aprobar sin el sponsor, y obligaría a añadir `aprobacion.rol`: cambio de contrato); añadir la clave `rol` al subdocumento sin cambiar el modelo (se saldría de la forma documentada en el `@property` del modelo y en data-model.md de la 003).
- **Nota para el equipo (acordada en el punto de control 1):** el contrato de la 003 **no tiene campo de rol** en `ActaConstitucion.aprobacion` (`aprobada_por`, `aprobada_en`, `comentario`, `registrada_por`). La 004 usa como rol el **cargo del sponsor** (`patrocinador.cargo`). Si en el futuro tuviera que aprobar otra persona distinta del sponsor, haría falta añadir `aprobacion.rol` al modelo: sería un **cambio de contrato** (PR propio que revisan los responsables afectados, ADR 0001), no algo que pueda hacer la 004.

### D-02. Corregir un acta aprobada: retirar antes la aprobación
- **Decisión:** un acta aprobada no se edita directamente. Mientras el proyecto está en Inicio, el gerente puede **retirar la aprobación** en una página de confirmación (`x-ui.confirmacion` en modo página) que explica las consecuencias. Al confirmar, en una transacción: el acta vuelve a `borrador`, `aprobacion` pasa a `null`, se reabre `inicio.acta_constitucion` y la bitácora guarda la aprobación retirada (`inicio.acta.aprobacion_retirada`). Después edita el acta y registra una aprobación nueva.
- **Justificación:** es una acción difícil de deshacer (se pierde la aprobación del sponsor), así que pasa por `x-ui.confirmacion` (`prompt.md` §5). Separarla de la edición hace explícita la consecuencia y mantiene siempre coherentes "acta aprobada" y "entregable completo".
- **Alternativas descartadas:** acta aprobada inmutable (no se podría corregir un error antes de avanzar); editar con un aviso y volver a borrador al guardar (la consecuencia queda escondida en un guardado normal y es más fácil perder la aprobación sin querer).

### D-03. Umbral de "alto" en la matriz de poder e interés: 3 o más
- **Decisión:** en la escala de 1 a 5, poder alto e interés alto son los valores **≥ 3**. Cuadrantes (matriz de Mendelow): Gestionar de cerca (poder alto, interés alto), Mantener satisfecho (alto, bajo), Mantener informado (bajo, alto), Monitorear (bajo, bajo).
- **Justificación:** con una escala impar el valor medio tiene que caer en algún lado; ante la duda, más atención al interesado (gestión conservadora). Coincide con los estados de `InteresadoFactory::cuadrante()` de la 003 (4-5 alto, 1-2 bajo), que quedan en el mismo cuadrante.
- **Alternativas descartadas:** ≥ 4 (el valor medio quedaría como "bajo" y un interesado dudoso solo se monitorearía); una matriz de 5 × 5 (25 celdas, difícil de leer con lector de pantalla y sin valor añadido para decidir la estrategia).

### D-04. En qué fases se cambia cada cosa
- **Decisión:** el **acta** se crea, edita, aprueba y retira su aprobación **solo con el proyecto en Inicio** y no cerrado; fuera de Inicio se muestra en modo lectura con el motivo. El **registro de interesados** se cambia en **cualquier fase** mientras el proyecto no esté cerrado. En pausa se puede trabajar (la pausa solo bloquea los cambios de fase, spec 003).
- **Justificación:** el acta autoriza el proyecto y se fija en Inicio; los cambios posteriores del proyecto van por las líneas base y el control de cambios (specs 006 y 008). En el PMBOK 7 (dominio Interesados) el registro de interesados se mantiene durante todo el proyecto. `EntregablesDeFase` lanza `LogicException` con un proyecto cerrado, así que la 004 impide los cambios antes de llamarlo.
- **Alternativas descartadas:** acta editable en cualquier fase (rompería la trazabilidad con el paso de fase aprobado); interesados solo en Inicio (contradice el PMBOK 7 y la spec 006 los necesita en Planificación).

### D-05. Eliminar un interesado
- **Decisión:** se **borra** tras una página de confirmación; la bitácora guarda todos sus datos (`inicio.interesado.eliminado`, con los valores anteriores). No se puede borrar si su `_id` está en `interesado_ids` de alguna `Comunicacion` del proyecto (spec 006): el sistema lo explica. Si era el último, se reabre `inicio.registro_interesados`.
- **Justificación:** el contrato de la 003 no tiene un campo de "activo" en `Interesado` (añadirlo sería cambio de contrato); la bitácora cumple la trazabilidad (principio III). Bloquear el borrado evita referencias rotas en el plan de comunicaciones.
- **Alternativas descartadas:** baja lógica (cambio de contrato); borrar también la referencia en las comunicaciones (modificaría datos de la spec 006).

## Decisiones del plan (`/speckit-plan`)

### D-06. Autorización: Gates de proyecto de la 002, sin Policy propia
- **Decisión:** los controladores autorizan con los Gates `proyecto.ver` y `proyecto.gestionar` (contrato de la 002) sobre el `Proyecto` de la ruta: un gerente ajeno recibe 404 y queda en la bitácora (`RegistroDenegaciones`, automático), el Superadmin recibe 403 con el mensaje de solo lectura al gestionar. Las rutas de un interesado usan enlaces con ámbito (`scopeBindings`): un interesado de otro proyecto da 404.
- **Justificación:** es lo que recomienda `docs/contratos.md` §1. Una Policy de área (`app/Policies/Inicio/`) obligaría a registrarla en `AppServiceProvider` (archivo de la 001, no de la 004) y no añadiría reglas: las reglas de la 004 que no son de acceso (fase y proyecto cerrado) son del ciclo de vida y van en el servicio (D-07).
- **Alternativas descartadas:** `ActaConstitucionPolicy`/`InteresadoPolicy` que extienden `PoliticaDeProyecto` (requieren tocar `AppServiceProvider`; si más adelante se quieren, es un cambio pequeño en un PR acordado con Manuel).

### D-07. Reglas del ciclo de vida en el servicio, con el patrón de la 003
- **Decisión:** `App\Services\Inicio\ReglasInicio` devuelve el **impedimento** (texto o `null`) para cambiar el acta (proyecto cerrado; fuera de Inicio) y para cambiar interesados (proyecto cerrado). Las páginas de formulario redirigen con el mensaje si hay impedimento, y los servicios vuelven a comprobarlo y lanzan `ValidationException` (campo `acta` o `interesado`), igual que `EntregablesDeFase::impedimentoManual()` de la 003. Las vistas usan el mismo impedimento para ocultar las acciones.
- **Justificación:** una sola fuente para la regla, probada con tests unitarios; mismo comportamiento que las pantallas de la 003 (coherencia, heurística de Nielsen n.º 4).
- **Alternativas descartadas:** responder 403 (no es un problema de permisos sino del estado del proyecto; la persona necesita el motivo, no un error).

### D-08. Transacciones, auditoría y entregables de fase
- **Decisión:** cada acción abre **una** transacción de MongoDB (`DB::connection('mongodb')->transaction`) en su servicio (`ActaConstitucionService`, `InteresadosService`) y dentro hace: el cambio, `Auditoria::registrar()` con `proyectoId` y, si corresponde, `EntregablesDeFase::completar()` o `reabrir()`, que participan en la misma transacción (no abren otra). Si algo falla, no queda nada.
  - Aprobar el acta → `completar($proyecto, 'inicio.acta_constitucion', 'Acta aprobada por {sponsor} ({cargo}).', new ReferenciaEntregable('Acta de constitución', $acta->id, 'Aprobada por {sponsor} ({cargo})'))`.
  - Retirar la aprobación → `reabrir($proyecto, 'inicio.acta_constitucion', 'Se retiró la aprobación del acta para corregirla.')`.
  - Alta de un interesado → `completar($proyecto, 'inicio.registro_interesados', 'Registro con N interesados.', new ReferenciaEntregable('Registro de interesados', $proyecto->id, 'N interesados'))` (idempotente: solo audita si cambia el estado).
  - Baja del último interesado → `reabrir($proyecto, 'inicio.registro_interesados', 'Ya no hay interesados registrados.')`.
- **Códigos de acción de la bitácora** (propios de la 004, prefijo del área): `inicio.acta.creada`, `inicio.acta.editada`, `inicio.acta.aprobada`, `inicio.acta.aprobacion_retirada`, `inicio.interesado.creado`, `inicio.interesado.editado`, `inicio.interesado.eliminado`. Elemento auditado: `ElementoAuditado('Acta de constitución', $acta->id, 'Acta de {codigo}')` y `ElementoAuditado('Interesado', $interesado->id, '{nombre} ({codigo})')`. Cambios con `Cambios::entre()` / `Cambios::delModelo()`; una edición sin cambios no escribe en la bitácora.
- **Justificación:** FR-017 y la regla de `AGENTS.md` ("dentro de la misma transacción que el cambio"). Mismo patrón que `GestionProyectosService`.

### D-09. Concurrencia
- **Decisión:** la **aprobación** es una actualización condicional atómica (`where _id = X and estado = borrador`); si no modifica ningún documento, el acta ya estaba aprobada y se responde con el aviso (FR-007). La **retirada** igual con `estado = aprobada`. La **creación** del acta se apoya en el índice único `actas_proyecto_unique` de la 003: si otra petición la creó antes, se redirige a su edición. Las ediciones normales: gana la última (la bitácora guarda las dos).
- **Justificación:** el mismo criterio que el paso de fase de la 003 (D-10 de la 003), sin bloqueos.
- **Riesgo residual aceptado (revisión antes del PR):** las reglas del ciclo de vida (fase y proyecto cerrado) y el bloqueo por audiencia de una comunicación se comprueban sobre el proyecto recién leído justo **antes** de abrir la transacción. Si el proyecto se cierra o cambia de fase en ese mismo instante, el cambio de la 004 podría entrar. Cerrarlo del todo exigiría escribir en el documento del proyecto dentro de la transacción (contrato de la 003); la ventana es de milisegundos y el efecto es un cambio legítimo del gerente que queda en la bitácora, así que se acepta.

### D-10. Presupuesto preliminar: importe en formato español, en centavos
- **Decisión:** el campo es texto con `inputmode="decimal"` y ayuda "Usa coma para los decimales: 45000,50". Acepta dígitos con puntos de miles opcionales y hasta dos decimales con coma (`45000`, `45.000,50`, `45000,5`). El Form Request lo valida con una expresión regular, exige > 0 y ≤ 1.000.000.000,00 y lo convierte a centavos enteros (de la cadena, sin pasar por `float`). Se muestra con `Dinero::formatear()`.
- **Justificación:** dinero en centavos enteros (contrato de la 003, D-08); formato de Ecuador; el sistema de diseño desaconseja `type="number"` para importes.

### D-11. Fechas
- **Decisión (actualizada en la implementación, opción A):**
  - **Fechas preliminares** (días del calendario, D-09 de la 003): se guardan como manda el contrato, a **medianoche UTC** del día escrito, con el cast `immutable_date` del modelo (`FechasInicio::diaDelCalendario()` interpreta `AAAA-MM-DD` de forma estricta). `x-ui.fecha` convierte siempre a la zona de presentación (`America/Guayaquil`, UTC-5), así que una medianoche UTC se vería como **el día anterior** (15/03 → 14/03). Para evitarlo, **un solo punto de conversión del área**: `FechasInicio::diaVisible($fecha)` devuelve el mismo día a medianoche de `Fechas::zona()`, y todas las vistas que muestran fechas preliminares lo usan (`<x-ui.fecha :valor="FechasInicio::diaVisible($acta->fecha_inicio_preliminar)" formato="fecha" />`). Ninguna vista repite `CarbonImmutable::create(...)`. El formulario de edición recibe la fecha guardada tal cual (`x-formulario.fecha` hace `format('Y-m-d')` sin cambiar de zona).
  - **Fecha de la aprobación**: la persona escribe un día (`AAAA-MM-DD`) que se valida contra "hoy" en `Fechas::zona()` (`before_or_equal:Fechas::ahora()->toDateString()`). Se guarda en `aprobacion.aprobada_en` como texto ISO 8601 a las **12:00 UTC** de ese día (`FechasInicio::mediodiaUtc()`); el subdocumento no tiene cast, así que el valor no se trunca y `x-ui.fecha` lo muestra en el mismo día en cualquier zona de UTC-11 a UTC+11 (las que comprueba `FechasInicioTest`; Ecuador incluido).
- **Por qué no funcionó guardar las fechas preliminares a mediodía UTC** (lo que se intentó primero): el cast `immutable_date` del modelo de la 003 llama a `asDate()`, que hace `startOfDay()` al leer (Laravel, `HasAttributes::asDate()`). Un 12:00 UTC guardado se lee como 00:00 UTC y `x-ui.fecha` lo vuelve a mostrar el día anterior. Cambiar el cast sería un cambio de contrato.
- **Tests:** `tests/Unit/Inicio/FechasInicioTest.php` (15/03, 30/04, 29/02/2028, 31/12, 01/01, mediodía en varias zonas y el caso que demuestra el desfase de la medianoche UTC) y `tests/Feature/Inicio/ActaHttpTest.php` y `AprobacionActaHttpTest.php` (lo que se escribe es lo que se ve, con finales de mes y de año).
- **Opción B (arreglo de raíz, fuera de la 004):** que el sistema de diseño ofrezca un modo "día del calendario" en `x-ui.fecha` (por ejemplo `formato="dia"`, que formatee la fecha sin convertir de zona) o que `App\Support\Fechas` tenga un método para días del calendario. Lo haría Manuel en un PR propio del sistema de diseño (y, si se quisiera cambiar cómo se guardan, en un PR de contrato de la 003). Afecta también a la **006 y la 007**, que tendrán fechas planificadas (cronograma, hitos) guardadas con el mismo cast. Cuando exista, la 004 cambiaría `FechasInicio::diaVisible()` por el modo nuevo en un único lugar.

### D-12. Supuestos y restricciones: un elemento por línea
- **Decisión:** se escriben en un `x-formulario.area-texto`, uno por línea. El Form Request separa por líneas, quita espacios y líneas vacías y exige de 1 a 20 elementos de ≤ 500 caracteres; los errores se muestran en el campo. Al editar se muestran unidos por saltos de línea.
- **Justificación:** no hay componente de lista editable y el diseño está congelado; no requiere JavaScript propio (`resources/js/app.js` no es de la 004) y es accesible con teclado y lector de pantalla.
- **Alternativas descartadas:** filas dinámicas con JavaScript (componente nuevo y JS fuera del área); un número fijo de campos (límite artificial y formulario largo).

### D-13. Matriz de poder e interés accesible sin componente nuevo
- **Decisión:** la matriz es una `<section>` con un título y una descripción de los ejes, y cuatro `x-ui.tarjeta` (nivel 3) en una rejilla de 2 × 2 (`grid gap-bloque md:grid-cols-2`, solo utilidades de maquetación, sin colores). El orden del HTML es el de la matriz clásica, el mismo que se ve: fila de poder alto (Mantener satisfecho, Gestionar de cerca) y después la de poder bajo (Monitorear, Mantener informado); por debajo de 768 px, una columna en el mismo orden. Cada tarjeta tiene en su título el nombre del cuadrante y el número de interesados; debajo, en texto, "Poder alto · Interés bajo" y la estrategia recomendada; y una lista (`<ul>`) con cada interesado (enlace a su ficha, cargo, poder e interés en texto). Un cuadrante vacío dice "Ningún interesado en este cuadrante.". No se usa el color para distinguir cuadrantes: el texto lo dice todo, así que vale igual en modo claro y oscuro. El registro en tabla (`x-ui.tabla`) debajo es la alternativa tabular con la columna "Cuadrante".
- **Justificación:** FR-014 y WCAG 2.2 AA (1.3.1, 1.3.2, 1.4.1, 2.1.1, 2.4.3, 2.4.7) con los componentes existentes (diseño congelado). El orden visual y el del DOM coinciden, así que el recorrido con el teclado sigue la vista.
- **Alternativas descartadas:** gráfico de dispersión con una librería (la dependencia es de la 005 y un gráfico de puntos es difícil de usar con lector de pantalla); `<table>` de 2 × 2 con listas en las celdas (las tablas con contenido estructurado en celdas se anuncian peor); componente `x-ui.matriz` nuevo (PR del sistema de diseño, innecesario).

### D-14. Ayuda del cuadrante sin JavaScript
- **Decisión:** el formulario del interesado incluye, junto a poder e interés (`x-formulario.opciones`, 5 opciones: 1 Muy bajo … 5 Muy alto), una ayuda fija con los cuatro cuadrantes, su regla ("poder 3 o más e interés 3 o más: Gestionar de cerca"…) y su estrategia recomendada. La ficha, el registro y la matriz muestran el cuadrante resultante, calculado por `CuadranteInteresado` (enum del área `Inicio`, no del contrato).
- **Justificación:** FR-015 sin JS fuera del área; el enum vive en `app/Services/Inicio/` porque `app/Models/Enums/` es contrato de la 003.

### D-15. Pantallas y navegación
- **Decisión:** rutas bajo `/proyectos/{proyecto}/acta…` y `/proyectos/{proyecto}/interesados…` en `routes/web/inicio.php` con el grupo `interno` (contrato en [contracts/rutas-http.md](contracts/rutas-http.md)). Cada pantalla incluye el indicador del ciclo de vida y migas `Portafolio › {proyecto} › Acta de constitución | Interesados`. Las dos pantallas principales se enlazan entre sí.
- **Pendiente (fuera de la 004):** el detalle del proyecto (`resources/views/portafolio/proyectos/detalle.blade.php`, de la 003) no tiene enlaces a las pantallas de las specs de fase y no hay forma de añadirlos desde la 004 (el `@stack('menu')` es del menú global y `MotorFases::pasosDelIndicador()` enlaza siempre al detalle). FR-020 necesita **un cambio en un archivo de la 003** (Manuel). Se propone en el punto de control 1; ver plan.md → Riesgos.
- **Estado tras el punto de control 1 (histórico):** **T040 queda bloqueada**. Motivo: la vista de detalle del proyecto no tiene punto de extensión para las specs de fase. La 004 no toca `detalle.blade.php` ni ningún archivo de la 003; mientras tanto se llega a las pantallas de Inicio por URL (`/proyectos/{proyecto}/acta` y `/proyectos/{proyecto}/interesados`) y, entre ellas, con la navegación `inicio.partes.navegacion`. Es una **dependencia pendiente** que afecta también a la **006, la 007 y la 009**: hace falta que la 003 añada en el detalle un punto de extensión (por ejemplo, un `@stack` o una lista de enlaces por fase) en un PR propio. Se anota en la descripción del PR.
- **Resuelto (2026-12-07, R-1 acordado con Manuel):** la 003 añade al detalle un punto de extensión genérico en un PR propio (`fix/spec-003-enlaces-fase`, PR #13): la sección "Accesos del proyecto" pinta el parcial `{area}.partes.enlaces-proyecto` de cada área (`inicio`, `planificacion`, `ejecucion`, `control`, `cierre`, `cmi`; docs/contratos.md §8). La 004 aporta `resources/views/inicio/partes/enlaces-proyecto.blade.php` con el acta y los interesados y su estado (T040, `EnlacesDetalleProyectoTest`), sin tocar `detalle.blade.php`. La 006, la 007, la 008, la 009 y el CMI usan el mismo punto.

### D-16. Sin datos de demostración nuevos ni dependencias
- **Decisión:** la 004 no añade seeders (los de la 003 ya generan actas e interesados coherentes en los 5 proyectos de demostración) ni paquetes de Composer o npm.
- **Justificación:** constitución VII y `docs/contratos.md` §2.

### D-17. Validación y textos
- **Decisión:** Form Requests en `app/Http/Requests/Inicio/` con `attributes()` en español; mensajes estándar de `lang/es/` (de la 002, sin cambiarlos). Si hace falta un mensaje propio, va en `messages()` del Form Request, no en `lang/`.
- **Justificación:** propiedad de archivos (`lang/es/` es de la 002; solo se pueden añadir claves y no hace falta).

## Verificación automática de accesibilidad (T044, 07/12/2026)

Toda la T044 se hizo de forma automatizada con Playwright y axe-core: el análisis de axe (abajo) y el recorrido con el teclado (sección siguiente). No se usó un lector de pantalla real: la estructura que anuncia (títulos, listas, nombres accesibles y relaciones de los errores) la comprueban axe y los tests HTTP.

**Cómo se hizo:**

- axe-core 4.14.1 con Playwright 1.65.2 (Chromium de la imagen `mcr.microsoft.com/playwright:v1.65.2-noble`, en la red de Docker Compose, sin añadir dependencias al proyecto) contra la app local con los datos de demostración.
- Reglas de WCAG 2.0, 2.1 y 2.2 A y AA (`wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa`, `wcag22aa`).
- 8 combinaciones por pantalla: modo claro y oscuro (emulando `prefers-color-scheme`; fondo `rgb(248, 250, 252)` y `rgb(11, 17, 32)`), 1440 y 768 px de ancho, y con y sin `prefers-reduced-motion: reduce`. En total, 104 análisis.
- Zoom al 200 %: ventana de la mitad de píxeles CSS (720 y 384 px) y comparación de `scrollWidth` con `clientWidth` del documento.
- PRY-001 solo se abrió con GET y no cambió (acta en borrador, 4 interesados, sin entradas en la bitácora). Lo que necesitaba datos se hizo en PRY-900, creado para la prueba: el acta quedó aprobada y sin interesados.
- Las pantallas con errores se prepararon enviando el formulario sin la validación del navegador. Se comprobó que hubiera campos con `aria-invalid="true"`.

**Resultado por pantalla:**

| # | Pantalla | Violaciones de axe (8 combinaciones) | A revisar (`color-contrast`) | Scroll horizontal al 200 % (1440 / 768 px) |
|---|---|---|---|---|
| 1 | Detalle del proyecto con "Accesos del proyecto" (PRY-001) | 0 | 4 | no / **sí (524 px en 384)**, ver abajo |
| 2 | Acta sin redactar (PRY-900) | 0 | 1 | no / no |
| 3 | Formulario del acta con errores (PRY-900) | 0 | 12 | no / no |
| 4 | Ficha del acta (PRY-001) | 0 | 1 | no / no |
| 5 | Edición del acta (PRY-001) | 0 | 1 | no / no |
| 6 | Aprobación con error de fecha (PRY-900) | 0 | 3 | no / no |
| 7 | Confirmación de retirar la aprobación (PRY-900) | 0 | 1 | no / no |
| 8 | Interesados con la matriz (PRY-001) | 0 | 8 | no / no |
| 9 | Registro de interesados vacío (PRY-900) | 0 | 2 | no / no |
| 10 | Alta de interesado con errores (PRY-900) | 0 | 10 | no / no |
| 11 | Ficha de un interesado (PRY-001) | 0 | 0 | no / no |
| 12 | Edición de un interesado (PRY-001) | 0 | 1 | no / no |
| 13 | Confirmación de eliminar un interesado (PRY-001) | 0 | 1 | no / no |

**"A revisar":** axe no puede calcular el contraste en dos casos. Ninguno es de la 004:

- Las cabeceras de las tablas (`x-ui.tabla`) y los botones (`x-formulario.boton`) tienen **fondo degradado** (`bgGradient`). Son componentes del sistema de diseño, cuyo PR comprobó el contraste AA en todo el recorrido del degradado.
- La flecha decorativa `▲` (`aria-hidden="true"`) del resumen de errores (`nonBmp`).

**Scroll horizontal en el detalle del proyecto (fuera de la 004):** en la pantalla 1, con 768 px al 200 % (384 px CSS), la página mide 524 px. Lo provoca la insignia de estado de la tarjeta "Fase actual", con el texto "Falta 1 entregable obligatorio: Acta de constitución aprobada por el sponsor". Está en `resources/views/portafolio/proyectos/_fase-actual.blade.php` (spec 003) y usa `x-ui.insignia`, que lleva `whitespace-nowrap` (sistema de diseño). La sección "Accesos del proyecto" que aporta la 004 no se desborda, y en PRY-003 (mensaje más corto) no hay scroll. Afecta a WCAG 1.4.10 (reajuste del contenido): se comunica a Manuel para que lo corrija la 003 o el sistema de diseño en un PR propio; la 004 no toca esos archivos.

### Recorrido con el teclado (T044)

Playwright pulsando Tab y Mayús+Tab, con la sesión de `gerente1`, en la matriz (`/proyectos/{PRY-001}/interesados`), los accesos del detalle (`/proyectos/{PRY-001}`) y el formulario del acta (`/proyectos/{PRY-901}/acta/editar`, sin enviarlo). Se hizo a 1440 y 768 px y en modo claro y oscuro: 12 recorridos.

| Pantalla | Paradas de Tab | Llega al final y vuelve con Mayús+Tab por el mismo camino (sin trampas) | "Saltar al contenido" primero y lleva a `<main>` | Foco visible en todas las paradas (contraste mínimo del indicador, claro / oscuro) | Orden del documento, sin `tabindex` positivo | Foco siempre dentro de la ventana |
|---|---|---|---|---|---|---|
| Matriz | 25 | sí | sí | sí (6,41:1 / 9,25:1) | sí | sí |
| Accesos del detalle | 16 | sí | sí | sí (6,41:1 / 9,25:1) | sí | sí |
| Formulario del acta | 28 | sí | sí | sí (6,41:1 / 9,25:1) | sí | sí |

- **Indicador de foco:** contorno de 3 px del token `foco` en el propio control. En las tarjetas de "Accesos del proyecto", el contorno se dibuja en la tarjeta entera (enlace estirado). Se midió 350 ms después de cada Tab, porque las transiciones duran como mucho 300 ms.
- **Matriz:** el teclado recorre los cuadrantes con interesados en el mismo orden en que se ven: "Gestionar de cerca" y después "Mantener informado". En PRY-001 los otros dos cuadrantes están vacíos y no tienen enlaces. El resultado es el mismo con dos columnas a 1440 y a 768 px.
- **Campos de fecha:** en Chromium, un `input[type=date]` recibe tres Tab (día, mes y año). Se cuentan como una sola parada.

## Verificación automatizada del quickstart (T043, 07/12/2026)

Los escenarios del [quickstart](quickstart.md) se ejecutaron con Playwright 1.65.2 contra la app local, con los datos de demostración. Hubo 58 comprobaciones de textos, estados, códigos HTTP y bitácora. PRY-001 y PRY-003 solo se abrieron con GET. Lo que guarda o borra datos se hizo en **PRY-901**, creado por el Superadmin para la prueba. Al final se comprobó en la base de datos que PRY-001 no cambió: el acta sigue en borrador, tiene 4 interesados y no hay entradas suyas en la bitácora.

| # | Escenario | Resultado |
|---|---|---|
| 1 | Accesos del detalle de PRY-001: "En borrador, pendiente de la aprobación del sponsor." y "4 interesados registrados…"; cada tarjeta lleva a su pantalla (FR-020) | ✅ 5/5 |
| 2 | Matriz de PRY-001: "Gestionar de cerca" = Rosa Vega, Patricia Luna y Ramiro Espinoza; Aspirantes en "Mantener informado" (SC-005) | ✅ 3/3 |
| 3 | El Superadmin crea PRY-901 en Inicio, asignado a Carlos Ruiz | ✅ 1/1 |
| 4 | Quickstart 1: tarjetas "Todavía no tiene acta…" y "Sin interesados…"; estado vacío, "Redactar el acta" e indicador del ciclo de vida | ✅ 5/5 |
| 5 | Quickstart 2: el foco va al resumen de errores; `aria-invalid` y error enlazado en cada campo; errores en presupuesto `0` y en fin anterior al inicio; lo escrito se conserva | ✅ 5/5 |
| 6 | Quickstart 3: "Borrador", "$ 45.000,50", 15/03/2027 y 31/12/2027 (el mismo día escrito) y los dos supuestos en dos líneas (SC-001) | ✅ 5/5 |
| 7 | Quickstart 4: con la fecha de mañana, error en la fecha; con hoy, "Aprobada" con la fecha, el sponsor (nombre y cargo) y el comentario | ✅ 3/3 |
| 8 | Quickstart 5: acta "Completo", interesados "Pendiente"; tarjetas "Aprobada por el sponsor." y "Sin interesados…" | ✅ 3/3 |
| 9 | Quickstart 6: 5/5 en "Gestionar de cerca" y 1/2 en "Monitorear"; "Pasar a Planificación"; tarjeta "2 interesados registrados…" (SC-001) | ✅ 5/5 |
| 10 | Quickstart 7: confirmación antes de cada baja; con uno queda "Completo" y con el último vuelve a "Pendiente" | ✅ 4/4 |
| 11 | Quickstart 8: al retirar la aprobación se abre la edición con el aviso; el acta vuelve a "Borrador" y su entregable a "Pendiente" | ✅ 4/4 |
| 12 | Quickstart 9: la bitácora muestra las entradas de Carlos de hoy (acta, aprobación, interesados) y el detalle con el valor anterior y el nuevo. En la base de datos, PRY-901 tiene `inicio.acta.creada`, `inicio.acta.aprobada`, 2 `inicio.interesado.creado`, 2 `inicio.interesado.eliminado` e `inicio.acta.aprobacion_retirada`, cada una con sus cambios, además de las de los entregables | ✅ 4/4 |
| 13 | Quickstart 10: Ana (otro gerente) abre el acta y los interesados de PRY-901: 404 en las dos y 2 entradas `acceso.denegado` | ✅ 2/2 |
| 14 | Quickstart 11: el Superadmin ve las tarjetas y las pantallas de PRY-001 sin controles de acción; un POST a mano a la aprobación de PRY-901 da 403 con "Como Superadmin tienes acceso de solo lectura al contenido de los proyectos." y el acta no cambia | ✅ 6/6 |
| 15 | Quickstart 12: PRY-003 (Ejecución) mantiene las tarjetas; el acta en "Solo lectura" con el motivo; los interesados se pueden editar | ✅ 3/3 |

**Notas:**

- En el escenario 14, la primera versión del script buscaba el texto "Registrar la aprobación" y encontró la frase "Falta registrar la aprobación del sponsor…". Era un falso positivo del script. Se corrigió buscando por rol: la página no tiene ningún enlace ni botón de acción.
- Los formularios vacíos o con errores se enviaron con la validación del navegador desactivada, para llegar a la validación del servidor. En el navegador, los campos `required` avisan antes de enviar.
- La bitácora (spec 002) no tiene filtro por proyecto: el escenario 9 del quickstart se hace filtrando por persona y fecha.

**Tiempos de SC-001 y SC-005: son de la ejecución automatizada, no de una persona.**

| Criterio | Medida automatizada | Límite |
|---|---|---|
| SC-001, acta completa (abrir el formulario, rellenarlo y guardarlo) | 1,4 s | 10 min |
| SC-001, cada interesado | 1,5 s y 1,5 s | 1 min |
| SC-005, abrir la matriz y obtener los nombres de "Gestionar de cerca" | 0,6 s | 10 s |

Estos tiempos solo demuestran que el flujo se completa sin pasos de más y que las pantallas responden rápido. No miden cuánto tarda una persona en leer, decidir y escribir, que es lo que piden SC-001 y SC-005.


# Research: Fase de Cierre (spec 009)

Decisiones de la spec 009. Modo autónomo autorizado por Valentina: en cada duda se adoptó la opción recomendada, salvo que contradijera `prompt.md`, `plan.md`, la constitución o un contrato de la 003. D-01 a D-05 son las respuestas de `/speckit-clarify`; las siguientes, decisiones de `/speckit-plan`.

## Decisiones de la aclaración (`/speckit-clarify`)

### D-01. Biblioteca de lecciones y aislamiento por proyecto
- **Decisión:** la biblioteca muestra a toda persona con sesión el contenido de las lecciones consolidadas de los proyectos cerrados. El proyecto (código, nombre y enlace) solo lo ve quien puede consultarlo (Gate `proyecto.ver`); los demás ven "Otro proyecto del portafolio".
- **Justificación:** `plan.md` §4 exige que las lecciones queden "disponibles para otros proyectos del portafolio" (en el PMBOK 7 son un activo de los procesos de la organización). El principio II de la constitución impide al gerente acceder a proyectos ajenos: la lección se comparte, pero el proyecto no se identifica ni se abre.
- **Alternativas descartadas:** mostrar el proyecto a todos (incumple el principio II); limitar la biblioteca al Superadmin (incumple `plan.md`).

### D-02. Quién aprueba el informe y quién aprueba el cierre
- **Decisión:** el gerente aprueba el informe (lo fija; `aprobado_por` es la persona del sistema, como en el resto de los documentos y en los datos de demostración de la 003). La aprobación del cierre la da el sponsor y el gerente la registra con su fecha, nombre, rol y comentario, que el motor de fases guarda en la transición de cierre.
- **Justificación:** separa el documento de medición (responsabilidad del gerente) de la decisión de gobierno (del sponsor), igual que la 004 y la 006.

### D-03. Elemento del alcance terminado
- **Decisión:** se cuentan los elementos finales (sin hijos) de la línea base de alcance vigente; uno está terminado si tiene al menos una actividad que no es hito y todas están al 100 %. Un elemento tiene hijos si otro elemento actual del proyecto lo nombra como padre (`padre_id` de la 006): los códigos de los proyectos ágiles (HU-01, HU-02…) no se anidan por prefijo, así que el código no sirve para saberlo (ajuste de la implementación). El informe lista además los elementos finales sin terminar (`sin_terminar`).
- **Justificación:** el contrato de la 006 enlaza las actividades con los elementos (`elemento_alcance_id`) y la 007 escribe su avance; es una medida objetiva y comprobable.

### D-04. Condiciones que dejan de cumplirse
- **Decisión:** las tres reglas del Cierre se evalúan sobre los datos actuales en cada acción de esta spec y al intentar cerrar; si un entregable completo ya no se cumple, se reabre con el motivo (`EntregablesDeFase::reabrir()`). Las pantallas muestran siempre la evaluación actual.
- **Justificación:** las specs 007 y 008 siguen permitiendo cambios en la fase de Cierre y esta spec no puede modificarlas. La comprobación al cerrar garantiza el criterio de `plan.md` ("no se puede cerrar con entregables sin aceptar ni con cambios pendientes").
- **Riesgo aceptado:** el botón genérico "Cerrar el proyecto" del detalle (spec 003) solo mira los entregables marcados. Si después de completarlos cambia algo en la 007 o la 008 y nadie vuelve a usar el cierre de esta spec, ese botón no lo detecta. Mitigación: el resumen del cierre muestra el aviso y la aprobación del cierre de esta spec vuelve a comprobar todo. Se avisa a Manuel en el PR por si la 003 quiere consultar a la spec dueña en el futuro.

### D-05. Lecciones de cierre
- **Decisión:** se registran con la pantalla de lecciones de la 008 (`control.lecciones.*`), que guarda la fase actual. Esta spec las lista por fase, enlaza con ese formulario y las consolida.
- **Justificación:** evita código duplicado (SonarQube) y conserva una sola regla de validación de las lecciones.

## Decisiones del plan (`/speckit-plan`)

### D-06. Autorización y reglas de fase
- **Decisión:** Gates `proyecto.ver` y `proyecto.gestionar` de la 002 en cada acción del proyecto: 404 y bitácora al gerente ajeno, 403 de solo lectura al Superadmin. `ReglasCierre` devuelve el impedimento de estado: proyecto cerrado, en pausa o fuera de la fase de Cierre. La biblioteca solo exige sesión (grupo `interno`).

### D-07. Forma del informe
- **Decisión:** `comparacion` conserva las claves del contrato de la 003 (`alcance.planificado/real/comentario`, `cronograma.fin_planificado/fin_real/comentario`, `costo.bac_centavos/ac_centavos/comentario`, `calidad.criterios_cumplidos/criterios_totales/comentario`) y añade dentro de cada dimensión los datos que necesita el informe: elementos planificados y terminados, diferencia en días, hitos, los indicadores del valor ganado (`pv`, `ev`, `cpi`, `spi`, `eac`, fecha de corte) y la evaluación de cada criterio de calidad. `fin_real` es `null` mientras haya actividades sin terminar.
- **Justificación:** el contrato describe un documento embebido que guarda "lo que calcula la spec dueña"; añadir campos dentro no cambia el modelo ni lo que leen otras specs (ninguna lee `informes_cierre`, salvo los datos de demostración de la 003, que siguen siendo válidos).

### D-08. Cierre con el motor de fases
- **Decisión:** `CierreProyecto::cerrar()` ejecuta primero, en su propia transacción, la comprobación de las condiciones (`CondicionesCierre`) y la reapertura de lo que ya no se cumple. Si falta algo, la confirma y avisa sin cerrar. Si todo se cumple, llama a `MotorFases::avanzar($proyecto, Fase::Cierre, $aprobacion)`, que cierra el proyecto en su transacción, con su actualización condicional y su bitácora (`portafolio.proyecto.cerrado`).
- **Justificación:** MongoDB no permite transacciones anidadas y el motor abre la suya. Además, el motor vuelve a comprobar los entregables obligatorios dentro de su transacción.

### D-09. Reutilización sin modificar
- **Decisión:** se reutilizan sin cambiarlos, igual que hizo la 007:
  - de la 006: los Form Requests extienden `App\Http\Requests\Planificacion\SolicitudPlanificacion`, la bitácora de altas y ediciones usa `BitacoraPlanificacion` y el plural de los textos `EntregablesPlanificacion::plural`;
  - de la 007: `App\Services\Ejecucion\Hoy` para "hoy";
  - de la 003: las reglas, mensajes y atributos de `AvanzarFaseRequest` y `aprobacionDe()` para la aprobación del cierre;
  - de la 004: `App\Services\Inicio\FechasInicio` para mostrar un día guardado como texto (`cierre/partes/dia`);
  - de la 008 (Davide): `App\Services\Control\ValoresDeCatalogo::todos(Catalogo::CATEGORIAS_LECCION)` para las categorías de las lecciones (pantalla de lecciones y biblioteca), la misma lista que valida su registro de lecciones.
- **Justificación:** misma responsable (004, 006, 007), API pública estática (003) o la fuente única de las categorías de lección (008). Evita código duplicado. Se avisa a Davide en el PR (solo se lee, sin modificarla).
- **Pendientes comunes del sistema de diseño (comprobado en `main` el 08/12/2026):** `x-ui.fecha` no tiene una opción "solo día" para un día guardado como texto, así que `cierre/partes/dia` sigue con `FechasInicio::diaVisible()` de la 004; tampoco existe `x-formulario.casillas`. Si se añaden, se cambian aquí.
- **Casillas de los criterios de calidad:** el sistema de diseño no tiene un grupo de casillas; `cierre/partes/criterios` las escribe con las clases de los tokens, como hizo la 006 con sus casillas (se indica en el PR).

### D-10. Bitácora
- **Decisión:** códigos `cierre.aceptacion.registrada`, `cierre.informe.guardado`, `cierre.informe.aprobado`, `cierre.informe.reabierto` y `cierre.lecciones.consolidadas`. La reapertura y la completitud de los entregables las registra `EntregablesDeFase`; el cierre, `MotorFases`.

### D-11. Aceptación formal sin colección nueva
- **Decisión:** la aceptación formal se guarda como la referencia y el comentario del entregable de fase `cierre.aceptacion_entregables` (`ReferenciaEntregable('Aceptación formal', <id de la entrada de la bitácora>, 'Aceptada por Rosa Vega (Sponsor) el 15/03/2027')`), y sus datos completos en la entrada `cierre.aceptacion.registrada`.
- **Justificación:** el contrato no tiene un modelo de aceptación y crear uno sería un cambio de contrato. La referencia apunta a la entrada inmutable de la bitácora.

### D-12. Fechas
- **Decisión:** las fechas que escribe la persona (aceptación, aprobación del cierre) se validan como no posteriores a hoy en la zona de presentación. La fecha de corte del valor ganado es "hoy" (`Hoy::dia()`). Los momentos (`aprobado_en` del informe) con `now()` y `x-ui.fecha`. **Los tests fijan la fecha y la hora** con `Carbon::setTestNow()`, también a las 22:00 de Ecuador.

### D-13. Concurrencia
- **Decisión:** la aprobación del informe es una actualización condicional (`aprobado_en = null`); si no cambia nada, se avisa. El informe se crea con el índice único `informes_cierre_unique`: si dos altas llegan a la vez, el índice impide el duplicado y la segunda falla sin guardar nada (caso muy improbable con un solo gerente por proyecto; ajuste de la implementación, sin manejo especial). El cierre lo protege el motor de fases (actualización condicional sobre la fase).

### D-14. Pantallas y navegación
- **Decisión:** las rutas cuelgan de `/proyectos/{proyecto}/cierre…` (`routes/web/cierre.php`, grupo `interno`) y la biblioteca de `/lecciones-aprendidas`. Pantallas: resumen, aceptación formal, informe (consulta y formulario), lecciones, aprobación del cierre y biblioteca. Todas las del proyecto tienen la navegación de la fase y el indicador del ciclo de vida.
- **Detalle del proyecto:** enlaza con el resumen y con la biblioteca mediante `cierre/partes/enlaces-proyecto.blade.php`, sin tocar `detalle.blade.php`.
- **Menú:** la biblioteca no tiene entrada en el menú principal, porque el layout es de la 001/002. Se propone a Manuel en el PR.

### D-15. Evitar los issues de SonarQube de la 006
- **Decisión:** sin campos ni parámetros sin usar, métodos con como mucho 3 `return`, sin ternarios anidados y sin la palabra «todo» en comentarios.

### D-16. Cardinalidad de métricas (spec 011)
- **Decisión:** 13 rutas nuevas; el test de la 011 usa las rutas reales más un margen, sin tocarlo (se comprueba con `composer calidad`).

### D-17. Sin datos de demostración nuevos ni dependencias
- **Decisión:** PRY-005 ya está cerrado con su informe y sus lecciones consolidadas (datos de la 003): sirve para comprobar la consulta y la biblioteca. La verificación usa proyectos de prueba nuevos. Sin paquetes nuevos.

## Verificación (`/speckit-implement`, T036 y T037)

Hecha por el agente el 08/12/2026 en http://localhost:8081, con la imagen oficial de Playwright 1.65.2 (Chromium) en Docker y axe-core 4.14. Se crearon proyectos de prueba nuevos de `gerente1@pmbok.local` (PRY-990 a PRY-995) con las factories de la 003 y las ayudas de los tests; los de demostración solo se abrieron.

### D-18. Quickstart con Playwright (T036)
- **Resultado:** 71 de 71 comprobaciones correctas en 23 s sobre PRY-992, recorriendo los 16 escenarios de [quickstart.md](quickstart.md): accesos desde el detalle, aceptación con pendientes, decisión del entregable (007) y rechazo de la solicitud (008), errores en línea (sin datos y con la fecha de mañana), comparación del informe (BAC, AC, EV, CPI, SPI, EAC), guardar, aprobar, reabrir y volver a aprobar el informe, lección de cierre registrada con la pantalla de la 008 y consolidación, intento de cierre con una lección nueva (no cierra y reabre el entregable con el motivo), aprobación del cierre con errores y con confirmación, solo lectura en el cierre y en las demás fases (un POST a mano no cambia nada), biblioteca con búsqueda y filtros (las lecciones de PRY-005 aparecen como "Otro proyecto del portafolio" para gerente1), CMI y bitácora del Superadmin, 404 para otro gerente, 403 para el Superadmin y PRY-004 en solo lectura.
- **Correcciones del guion (no de la aplicación):** selectores por `name` en vez de la etiqueta visible ("Resumen" lleva el texto de obligatorio) y lectura de la redirección de `fetch` con `redirect: 'manual'` (tipo `opaqueredirect`, estado 0).

### D-19. Accesibilidad con axe-core y el teclado (T037)
- **axe:** 22 pantallas (resumen, aceptación, informe, lecciones, aprobación y confirmación en sus estados vacío, con pendientes, completo y cerrado; formularios con errores; los dos diálogos de confirmación abiertos; biblioteca con resultados, sin resultados y con filtros no válidos; detalle del proyecto con las tarjetas) en 8 combinaciones cada una (claro y oscuro, 1440 y 768 px, con y sin movimiento reducido): **0 violaciones** de WCAG 2.2 AA en los 176 análisis.
- **Corregido:** la confirmación del cierre tenía dos `<h1>` (el del encabezado de la página y el de `x-ui.confirmacion`); ahora sigue el patrón de la 003 (migas y el componente, que lleva el único `<h1>`), con un test.
- **Teclado** (claro y oscuro, 1440 y 768 px): el formulario del informe (26 paradas) y la biblioteca (25) empiezan por "Saltar al contenido", tienen el foco visible y Mayús+Tab recorre lo mismo al revés. En la aprobación del cierre el guion marca como "sin foco visible" la cuarta parada del campo de fecha: es el botón del calendario nativo, que dibuja su propio anillo de foco (comprobado con una captura), así que es un falso positivo del guion, que solo mira el contorno del campo. En la confirmación el foco empieza en "Cancelar" (`autofocus` del componente, la opción segura); desde ahí Tab llega a "Sí, cerrar el proyecto" y después recorre toda la página desde "Saltar al contenido" (comprobado aparte).
- **Fuera de la 009 (se avisa en el PR, sin tocarlo):** al 200 % de zoom (360 y 384 px de ancho), el detalle del proyecto en Cierre se desborda en horizontal: la insignia de la fase actual de la 003 (`portafolio/proyectos/_fase-actual`, texto de `MotorFases::resumen()`) no admite saltos de línea (`whitespace-nowrap` de `x-ui.insignia`) y lista los nombres largos de los entregables que faltan. Pasa con cualquier fase con varios entregables pendientes de nombre largo; lo decide el responsable de la 003 y del sistema de diseño.

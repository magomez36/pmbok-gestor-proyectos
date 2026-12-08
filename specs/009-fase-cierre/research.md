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
- **Decisión:** se cuentan los elementos finales (sin hijos) de la línea base de alcance vigente; uno está terminado si tiene al menos una actividad que no es hito y todas están al 100 %.
- **Justificación:** el contrato de la 006 enlaza las actividades con los elementos (`elemento_alcance_id`) y la 007 escribe su avance; es una medida objetiva y comprobable.

### D-04. Condiciones que dejan de cumplirse
- **Decisión:** las tres reglas del Cierre se evalúan sobre los datos actuales en cada acción de esta spec y al intentar cerrar; si un entregable completo ya no se cumple, se reabre con el motivo (`EntregablesDeFase::reabrir()`). Las pantallas muestran siempre la evaluación actual.
- **Justificación:** las specs 007 y 008 siguen permitiendo cambios en la fase de Cierre y esta spec no puede modificarlas. La comprobación al cerrar garantiza el criterio de `plan.md` ("no se puede cerrar con entregables sin aceptar ni con cambios pendientes").
- **Riesgo aceptado:** el botón genérico "Cerrar el proyecto" del detalle (spec 003) solo mira los entregables marcados. Si después de completarlos cambia algo en la 007 o la 008 y nadie vuelve a usar el cierre de esta spec, ese botón no lo detecta. Mitigación: el resumen del cierre muestra el aviso y la aprobación del cierre de esta spec vuelve a comprobar todo. Se avisa a Manuel en el PR por si la 003 quiere consultar a la spec dueña en el futuro.

### D-05. Lecciones de cierre
- **Decisión:** se registran con la pantalla de lecciones de la 008 (`control.lecciones.*`), que guarda la fase actual. Esta spec las lista por fase, enlaza con ese formulario y las consolida.
- **Justificación:** evita código duplicado (SonarQube) y conserva una sola regla de validación de las lecciones.

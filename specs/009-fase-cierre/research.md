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
  - de la 003: las reglas, mensajes y atributos de `AvanzarFaseRequest` y `aprobacionDe()` para la aprobación del cierre.
- **Justificación:** misma responsable (006, 007) o API pública estática (003). Evita código duplicado.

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

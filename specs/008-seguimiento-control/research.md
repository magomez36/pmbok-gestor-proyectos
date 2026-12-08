# Investigación y decisiones: Seguimiento, control y cambios (spec 008)

Formato: **Decisión**, **Justificación** y **Alternativas descartadas**. D-01 a D-08 vienen de `/speckit-clarify`; el resto, de `/speckit-plan`. Davide autorizó el modo autónomo.

### D-01. Quién decide una solicitud de cambio
- **Decisión:** el gerente registra la decisión del comité o del sponsor con un comentario. `decision.por` es quien la registra.
- **Justificación:** `prompt.md` §2 solo tiene dos roles y el Superadmin no modifica el contenido de los proyectos (`AccesoProyectos::gestionar`). Es el patrón de la aprobación de fase de la 003 y el de sus datos de demostración.
- **Alternativas descartadas:** que apruebe el Superadmin (contradice la regla de acceso de la 002); un rol nuevo (cambio de `prompt.md`).

### D-02. Estados
- **Decisión:** `registrada` → `en_analisis` → `aprobada` o `rechazada`. Guardar el análisis pasa a `en_analisis`; solo desde ahí se decide. Una decisión no se deshace: se registra otra solicitud.
- **Justificación:** son los estados del contrato, y el análisis de impacto es obligatorio según `plan.md`.

### D-03. Qué cambia al aprobar
- **Decisión:** la versión nueva parte del contenido de la vigente con el cambio aplicado, y el mismo cambio se aplica a la planificación:
  - **Cronograma:** los días se aplican a las actividades sin terminar que elige el gerente. Una que ya empezó conserva el inicio y mueve el fin; una sin empezar mueve los dos.
  - **Costo:** una partida nueva (`SC-03 · título`) asignada a una actividad sin terminar, cuyo valor planificado varía en el mismo importe.
  - **Alcance:** un elemento nuevo de primer nivel o el nombre nuevo de uno existente.
- **Justificación:** usa el impacto que ya guarda el contrato, sin campos nuevos. El caso de demostración (`SC-01` de `PRY-004`) sigue la misma regla del cronograma. Partir de la versión vigente garantiza que solo cambia lo aprobado.
- **Alternativas descartadas:** guardar la planificación propuesta en la solicitud (cambio de contrato); solo una instantánea de los datos vivos (mezclaría cambios no aprobados); mover las actividades por dependencias (el cálculo del cronograma es de la 006).

### D-04. Un cambio de costo versiona también el cronograma
- **Decisión:** si afecta al costo, se crea una versión nueva del costo y otra del cronograma.
- **Justificación:** PV y EV salen de `valor_planificado_centavos` de la línea base del cronograma, y BAC, de la de costo. Sin las dos, la suma de los valores planificados dejaría de ser el BAC y el proyecto terminado tendría EV distinto de BAC.

### D-05. Valor planificado de una actividad a medias
- **Decisión:** fracción = días transcurridos ÷ duración, contando el día de inicio y el de corte; 0 antes del inicio y 1 desde el fin.
- **Justificación:** el contrato trata la fecha de corte como un día incluido. En actividades completamente pasadas o futuras da lo mismo que la regla de referencia de la 003.

### D-06. Corte en una fecha pasada
- **Decisión:** el AC se limita a la fecha de corte. El avance es el actual, salvo en las actividades con `inicio_real` posterior al corte, que cuentan 0. Las líneas base son las vigentes. La pantalla avisa si el corte no es hoy.
- **Justificación:** el contrato no guarda la historia del avance. Para la tendencia están las mediciones guardadas.
- **Alternativas descartadas:** prohibir fechas pasadas (impide el corte de fin de mes hecho al día siguiente).

### D-07. Seguimiento reciente
- **Decisión:** un riesgo abierto está al día si su último seguimiento tiene 30 días o menos. Sin riesgos abiertos, la regla se cumple.
- **Justificación:** el catálogo de la 003 pide "un seguimiento reciente" sin fijar el plazo, y un mes es la frecuencia de los hitos con el sponsor en los datos de demostración.

### D-08. Solicitudes resueltas en un proyecto sin solicitudes
- **Decisión:** el entregable `control.control_cambios` se revisa al registrar una solicitud, al decidirla y al guardar una medición.
- **Justificación:** es obligatorio: sin el tercer caso, un proyecto sin cambios nunca podría pasar a Cierre.

### D-09. Indicadores
- **Decisión:** `CalculadoraIndicadores` implementa `ServicioIndicadores` y se registra en `AppServiceProvider`. `FuenteIndicadores` lee los datos de todos los proyectos con un número fijo de consultas, y `CalculoValorGanado` es aritmética pura.
- **Definiciones** (según las descripciones del catálogo):
  - desviación del presupuesto = (AC − EV) ÷ EV;
  - entregables aceptados = aceptados ÷ presentados al menos una vez;
  - hitos cumplidos = cumplidos en plazo ÷ vencidos;
  - capacitación = horas de los miembros activos ÷ miembros activos (las de quien dejó el equipo ya no están en él);
  - rotación = bajas ÷ altas.
- Los de estado (entregables y riesgos) usan el estado actual; los que tienen fecha, la de corte.

### D-10. Semáforo
- **Decisión:** `SemaforoIndicador` compara con los umbrales de `indicadores_kpi` en los dos sentidos, tras redondear a dos decimales.
- **Justificación:** la 005 tiene un evaluador de salud en su área, pero aún no está en `main`, y solo cubre CPI y SPI. La 010 podrá unificarlos.

### D-11. Aislamiento
- **Decisión:** Gates `proyecto.ver` y `proyecto.gestionar` sobre el proyecto de la ruta, y cada registro se busca dentro de ese proyecto. Sin Policies nuevas.

### D-12. Concurrencia
- **Decisión:** dentro de la transacción se relee la solicitud y se comprueba su estado. Los índices únicos de código y de versión impiden duplicados.

### D-13. Acciones de la bitácora
`control.medicion.guardada`, `control.cambio.registrado`, `control.cambio.editado`, `control.cambio.analizado`, `control.cambio.aprobado`, `control.cambio.rechazado`, `control.linea_base.versionada`, `control.riesgo.seguimiento`, `control.leccion.registrada` y `control.leccion.editada`.

### D-14. Cómo se llega a las pantallas
- **Decisión:** las cuatro pantallas comparten una navegación (`control.partes.navegacion`). El detalle del proyecto es de la 003 y no se toca aquí.
- **Consecuencia:** falta el enlace desde el detalle, igual que en la 004. Se propone a Manuel un PR propio que lo añada para todas las fases.
- **Actualización (2026-12-07, `fix/spec-008-accesos-detalle`)**: la 003 añadió el punto de extensión `partes/enlaces-proyecto` (`docs/contratos.md` §8). Seguimiento y control aporta ahí un acceso a cada una de sus cinco pantallas.

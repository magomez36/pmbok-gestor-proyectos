# Investigación y decisiones: CMI básico (spec 005)

Formato: **Decisión**, **Justificación** y **Alternativas descartadas**. D-01 a D-06 vienen de `/speckit-clarify`; el resto, de `/speckit-plan`. Davide autorizó el modo autónomo: se adoptó la opción recomendada salvo que contradijera `prompt.md` o la constitución.

## Decisiones de /speckit-clarify

### D-01. Regla de salud
- **Decisión:** cada índice (CPI y SPI) tiene su semáforo según los umbrales de su fila de `indicadores_kpi`; la salud del proyecto es el peor de los dos. El valor se redondea a dos decimales antes de comparar.
- **Justificación:** es la regla D-05 de la 003. Al redondear antes, la cifra que se ve y el color nunca se contradicen ("0,95" en amarillo), y las mediciones guardadas ya tienen dos decimales.
- **Alternativas descartadas:** guardar la salud en el proyecto (dato derivado que se desincroniza); comparar sin redondear.

### D-02. Proyecto sin mediciones
- **Decisión:** salud verde con el texto "Sin mediciones todavía"; CPI y SPI, "Sin datos". Con un solo índice, decide ese.
- **Justificación:** D-05 de la 003 y sus datos de demostración (`PRY-001` y `PRY-002` en verde sin mediciones). El texto evita leer el verde como un resultado medido.
- **Alternativas descartadas:** un cuarto estado gris (`x-ui.semaforo` solo admite tres colores y el diseño está congelado).

### D-03. Origen del CPI y del SPI hasta la spec 008
- **Decisión:** `LectorDesempeno` usa `ServicioIndicadores::kpisDePortafolio()` si el contenedor tiene una implementación registrada (`bound()`). Si no, lee la última medición guardada de `cpi` y `spi` en `mediciones_kpi`.
- **Justificación:** la 003 no registra implementación y resolver la interfaz fuera de un test lanza una excepción. El contrato `indicadores.md` nombra las mediciones guardadas como fuente de la 005 y la 010, y las de demostración coinciden con la regla de referencia. Cuando la 008 registre la suya, los cuadros la usan sin cambios.
- **Alternativas descartadas:** implementar la interfaz aquí (es de la 008); esperar a la 008 (bloquea el MVP); registrar el doble de prueba en la aplicación (datos falsos en pantalla).

### D-04. Alertas
- **Decisión:** salud roja, salud amarilla, proyecto en pausa y, desde Ejecución, ausencia de CPI y SPI. Un proyecto cerrado no tiene alertas.
- **Justificación:** salen de datos existentes y siempre hay algo que hacer con ellas. La falta de mediciones compensa el verde por defecto de D-02 justo cuando deja de ser razonable.
- **Alternativas descartadas:** alertar por días en la fase (`prompt.md` no da un límite y habría que inventarlo); por riesgos o incidentes (son KPIs de la 010).

### D-05. Cuadro general del gerente
- **Decisión:** `/cuadro-de-mando` es una sola pantalla para los dos roles. El gerente ve el resumen de sus proyectos, sin la distribución por gerente.
- **Justificación:** la tarjeta de la portada del gerente necesita un destino aunque tenga varios proyectos, y el filtro por rol ya existe (`AccesoProyectos::limitarConsulta`).
- **Alternativas descartadas:** dos pantallas casi iguales; llevar al gerente a "Mis proyectos" (no tiene semáforo).

### D-06. Proyectos cerrados
- **Decisión:** se cuentan aparte y aparecen en la lista completa. La salud, la fase y el gerente cuentan solo los abiertos.
- **Justificación:** es el criterio de la portada de la 003, y `plan.md` (009) pide que los cerrados sigan contando en el portafolio.
- **Alternativas descartadas:** mezclarlos en las distribuciones (un cerrado en rojo parecería accionable).

## Decisiones de /speckit-plan

### D-07. Librería de gráficos: Chart.js 4
- **Decisión:** `chart.js` (MIT, sin dependencias de servicios externos) como dependencia de npm, con solo los módulos de barras registrados y cargada con `import()` únicamente en las páginas que tienen una gráfica.
- **Justificación:** `prompt.md` §6 pide una librería de gráficos en JavaScript y `AGENTS.md` asigna a la 005 ese cambio en `package.json`. Admite los colores `rgb(…)` de `colorDeToken()` y repintar con `update()`. La 010 la reutiliza para las tendencias.
- **Alternativas descartadas:** ApexCharts (licencia con condiciones comerciales), D3 (demasiado código propio para barras), SVG a mano (no es una librería).

### D-08. Datos de las gráficas y accesibilidad
- **Decisión:** la tabla va siempre en la página y es la fuente de la gráfica: el `<canvas>` apunta a ella con `data-tabla` y el JavaScript lee las etiquetas y los valores de sus celdas. El canvas es decorativo (`aria-hidden`) y su contenedor está oculto hasta que se dibuja.
- **Justificación:** gráfica y tabla no pueden mostrar datos distintos; sin JavaScript queda la tabla; un lector de pantalla no oye lo mismo dos veces.
- **Alternativas descartadas:** datos duplicados en JSON; `role="img"` con un texto largo junto a una tabla con lo mismo.

### D-09. Una sola serie con el token `primario`
- **Decisión:** las dos gráficas (por fase y por gerente) son barras horizontales de una serie con el token `primario`. El reparto por color de cada gerente va en la tabla.
- **Justificación:** barras apiladas en verde, amarillo y rojo dependerían del color (WCAG 1.4.1).
- **Alternativas descartadas:** tramas por serie (requieren un complemento y un diseño nuevo).

### D-10. Autorización
- **Decisión:** `Gate::authorize('view', $proyecto)` (Policy de la 003) en el cuadro de un proyecto, `viewAny` en el general y `AccesoProyectos::limitarConsulta()` en toda consulta de varios proyectos. Sin Policies nuevas.
- **Justificación:** el cuadro muestra un proyecto y verlo es exactamente `view`. Una segunda regla podría divergir.

### D-11. Portada sin tocar su controlador
- **Decisión:** las dos vistas de `resources/views/acceso/panel/` cambian solo la tarjeta (añaden `href`) y la sección del cuadro de mando, que incluye `cmi.partes.resumen-portada`. El parcial obtiene sus datos con `@inject`, como `portafolio.partes.progreso-ciclo`. `InicioTest` y `ResumenPortafolioTest` cambian las comprobaciones de "Próximamente".
- **Justificación:** `docs/sistema-de-diseno.md` ("Accesos rápidos") y el reparto de Manuel encargan este cambio a la 005. `InicioController` queda intacto.
- **Alternativas descartadas:** pasar los datos por `InicioController` (más superficie ajena).

### D-12. Enlace del menú
- **Decisión:** las pantallas del área añaden "Cuadro de mando" con `@push('menu')`. No se toca el layout.
- **Justificación:** es el mecanismo documentado. Un enlace fijo en todas las páginas necesita el acuerdo del responsable del layout; se propone en el PR.

### D-13. Fecha de corte
- **Decisión:** el cálculo se pide para el día de hoy en la zona de presentación. Para mostrar una fecha de corte (día sin hora, D-09 de la 003) se interpreta en `Fechas::zona()` antes de pasarla a `x-ui.fecha`, igual que hace `_historial.blade.php` de la 003. De las mediciones se toma la última sin límite superior.
- **Justificación:** `x-ui.fecha` convierte la medianoche UTC al día anterior en Ecuador. No hay mediciones futuras, y un límite con la fecha local ocultaría las de hoy entre las 19:00 y la medianoche.

### D-14. Rendimiento
- **Decisión:** el cuadro general carga los proyectos visibles con su gerente y hace un número fijo de consultas: entregables con `ResumenPortafolio::obligatoriosDe()` (solo los de la página), la última medición de cada índice con una agregación y los umbrales una vez. La lista se pagina de 20 en 20 en memoria.
- **Justificación:** la salud se calcula y hay que conocer la de todos para contar y ordenar. El índice único `{proyecto_id, indicador, fecha_corte}` de la 003 sirve a la agregación.

### D-15. Sin escrituras
- **Decisión:** la spec no escribe nada: no hay colecciones, índices, migraciones, transacciones ni entradas nuevas en la bitácora.

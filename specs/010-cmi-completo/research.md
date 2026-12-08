# Investigación y decisiones: CMI completo (spec 010)

Las aclaraciones de [spec.md](spec.md) son parte de estas decisiones. El agente trabajó en modo autónomo y Davide las revisa en el PR.

### D-01. Origen de los valores
- **Decisión:** `LectorDesempeno` (005) ya pide los KPIs de todos los proyectos a `ServicioIndicadores`. Ahora conserva el resultado completo en `Desempeno::$kpis`, y de ahí salen los 14 valores, el presupuesto (BAC) y el ejecutado (AC).
- **Justificación:** una sola llamada por página y ningún cálculo paralelo al de la 008 (FR-002).

### D-02. Semáforo de cada indicador
- **Decisión:** se usa `SemaforoIndicador` de la 008, que ya conoce el sentido del indicador y redondea a dos decimales antes de comparar.
- **Alternativas descartadas:** ampliar `Semaforo::segunUmbrales()` de la 005 (dos reglas que podrían divergir).

### D-03. Tendencia
- **Decisión:** las mediciones de las últimas ocho fechas de cada perspectiva. Cada indicador muestra una línea en SVG, hecha en el servidor y decorativa, y un texto: "Mejora", "Empeora" o "Sin cambios", según las dos últimas mediciones y el sentido del indicador. Debajo, una tabla con todos los valores por fecha.
- **Justificación:** catorce gráficas de Chart.js en una página pesan más y cada una necesitaría su propia tabla.

### D-04. Ranking
- **Decisión:** la lista "Todos los proyectos" de la 005 pasa a ser el ranking: puesto, CPI y SPI, de peor a mejor salud. Los cerrados van al final, sin puesto. Sigue paginada de 20 en 20.
- **Alternativas descartadas:** otra tabla con los mismos proyectos en otro orden.

### D-05. Presupuesto total y ejecutado
- **Decisión:** suma del BAC y del AC de todos los proyectos visibles, abiertos y cerrados. Un proyecto sin línea base de costo suma cero.
- **Justificación:** es la misma suma que hace `KpisPortafolio`.

### D-06. Exportación
- **Decisión:** un `Informe` intermedio (tablas con cabecera y filas) que construyen `InformeProyecto` e `InformeGeneral` con los mismos objetos que la pantalla. `EscritorPdf` (Dompdf) y `EscritorExcel` (OpenSpout) solo lo escriben. En Excel cada tabla es una hoja y las cifras son números.
- **Justificación:** los dos formatos no pueden tener datos distintos (SC-002). Dompdf convierte HTML sin un navegador en el servidor. OpenSpout no necesita la extensión `gd`, que la imagen de Docker no tiene y PhpSpreadsheet exige.
- **Seguridad:** en Excel todo texto es una celda de texto (`StringCell`), nunca una fórmula. En el PDF, Blade escapa los datos, y Dompdf trabaja sin recursos remotos, PHP ni JavaScript.
- **Límite conocido:** el PDF de Dompdf no tiene etiquetas de accesibilidad. La pantalla y el Excel son la alternativa accesible.

### D-07. Configuración
- **Decisión:** las pantallas están en `/cuadro-de-mando/indicadores` y `/cuadro-de-mando/catalogos`, con enlaces en el cuadro general para el Superadmin. Solo se cambian la meta y los dos umbrales.
- **Justificación:** el menú es del layout, que amplía la 012.

### D-08. Valores de catálogo
- **Decisión:** la clave se genera del nombre al crear y no cambia nunca, porque es lo que guardan los proyectos. El nombre se compara sin mayúsculas ni tildes. Se lee y se escribe el catálogo en la misma transacción.

### D-09. Satisfacción del sponsor
- **Decisión:** una medición de origen `manual` por fecha, que no puede ser futura. Registrar otra vez la misma fecha la sustituye, y la bitácora guarda el valor anterior. Reutiliza `ReglasControl::cambiar()` de la 008 (transacción y proyecto abierto).

### D-10. Observaciones de la revisión de la 005
- **Hecho:** la altura de las gráficas la pone `graficas.js`, sin `style` en línea.
- **Resuelto por la 008:** "Datos al" es el día de hoy para los dos índices, porque se calculan al momento.
- **Para la 012:** el enlace fijo del menú (el layout es suyo) y el cálculo del resumen en cada visita a la portada, que hace un número fijo de consultas.

# Investigación y decisiones: spec 012

### D-01. Método de la auditoría
- **Decisión:** dos partes. (1) Una revisión automática de todas las pantallas con axe-core, que cubre lo que una herramienta puede comprobar (contraste, nombres accesibles, etiquetas, estructura, ARIA, idioma…), más el reflujo, los errores de JavaScript y las respuestas 404 y 5xx. (2) Una revisión manual con las 10 heurísticas de Nielsen y con los criterios WCAG 2.2 AA que ninguna herramienta decide sola (foco no oculto, tamaño de los objetivos, autenticación accesible, entrada redundante, ayuda coherente, orden y visibilidad del foco), apoyada en capturas de cada pantalla y en el recorrido con teclado. El resultado está en [auditoria.md](auditoria.md), con la escala de gravedad de Nielsen (0 a 4).
- **Justificación:** las herramientas automáticas detectan alrededor de un tercio de los problemas WCAG; el resto exige criterio. Las heurísticas son lo que pide `prompt.md` §5.
- **Alternativas descartadas:** solo axe DevTools a mano en cada pantalla, como en las specs anteriores (no se puede repetir en cada PR); Lighthouse (puntúa una página cada vez y usa el mismo motor, axe-core).

### D-02. Herramienta de la revisión automática
- **Decisión:** un script de Node versionado, `tests/Accesibilidad/auditoria.mjs`, con `playwright` (Chromium sin interfaz) y `axe-core`, como dependencias de desarrollo de npm. Inyecta `axe.min.js` en cada página y ejecuta las etiquetas `wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa`, `wcag22aa` y `best-practice`.
- **Justificación:** es la combinación que ya se usó para verificar a mano las specs 005, 008 y 010, ahora repetible. `axe-core` es el motor de referencia del sector (axe DevTools, Lighthouse) y no da falsos positivos por diseño. `playwright` se fija a una versión exacta porque debe coincidir con el Chromium que instala (`npx playwright install` en CI) o con la imagen `mcr.microsoft.com/playwright:v1.65.2-noble` en local.
- **Alternativas descartadas:** `@axe-core/playwright` (un envoltorio más para lo mismo); el plugin de navegador de Pest (exigiría Chromium dentro del contenedor `app` y alargaría `composer test`, que tiene un límite de cobertura que no tiene que ver con esto); `pa11y` (otra dependencia y otro motor, HTML_CodeSniffer, con más falsos positivos).

### D-03. Qué pantallas y en qué condiciones
- **Decisión:** el script entra con los cuatro usuarios de demostración en paralelo y recorre en anchura todos los enlaces internos, sin enviar formularios. Agrupa las direcciones por tipo (los identificadores se sustituyen por `{id}`) y revisa `MUESTRAS` de cada tipo por usuario (1 por defecto). Combinaciones por defecto: claro y oscuro a 1440 y 768 px y claro a 320 px. En CI: claro 1440, oscuro 768 y claro 320.
- **Justificación:** seguir enlaces encuentra solas las pantallas nuevas (no hay que mantener una lista); cuatro usuarios cubren los dos roles y los cinco proyectos (cada fase, en pausa y cerrado). Las pantallas de formulario con errores ya las cubrió cada spec con su verificación y sus tests estructurales; enviar formularios cambiaría los datos de un entorno compartido. En CI, tres combinaciones mantienen el contraste en los dos modos y los dos anchos estrechos, en unos 3 minutos.
- **Medido:** 279 pantallas de 123 tipos × 5 combinaciones = 1 395 análisis en 315 s en local (sección "Resultados" de auditoria.md).

### D-04. Reflujo a 320 px (WCAG 1.4.10)
- **Hallazgo:** a 320 px cuatro tipos de pantalla obligaban a desplazarse en horizontal: un correo o un valor largo sin espacios en una lista de datos (ficha del interesado, estado del sistema), una insignia larga con `whitespace-nowrap` (fase actual en el detalle del proyecto) y una columna de rejilla que crecía con la tabla que contiene (portada del Superadmin).
- **Decisión:** un bloque de `app.css` que solo actúa por debajo de 40rem (640 px): `overflow-wrap: anywhere` en títulos, párrafos, elementos de lista, términos y descripciones y leyendas de tabla; `white-space: normal` en `.insignia`; y `min-width: 0` en los hijos de las rejillas de `main`. Las tablas siguen desplazándose dentro de su región, que es la excepción que admite el criterio.
- **Justificación:** corrige las cuatro pantallas y cualquier otra con el mismo patrón sin tocar componentes ni vistas de otras specs. Al actuar solo por debajo de 640 px, escritorio y tableta no cambian, así que respeta el diseño congelado. `app.css` es un archivo compartido de la 012.
- **Alternativa descartada:** cambiar el componente `x-ui.insignia` y las tres vistas (PR propio del sistema de diseño y de otras specs, para un problema que una regla común resuelve).

### D-05. Datos de demostración
- **Decisión:** no se crea `database/seeders/Demo/`. Los usuarios de la 002 y los cinco proyectos de la 003 ya cumplen R-8.7 y los usa también la demostración desplegada (spec 011, `DemostracionDesplegada`). `DatosDemostracionTest` comprueba con `DatabaseSeeder` lo que pide el enunciado (1 + 3 usuarios, 5 proyectos, las cinco fases, en pausa y cerrado, verde, amarillo y rojo con los cálculos reales de la 008) y que todas las pantallas de cada proyecto (las rutas GET con solo `{proyecto}`) abren con su gerente y con el Superadmin.
- **Justificación:** un seeder propio duplicaría datos que son contrato de la 003 y separaría la demostración local de la desplegada.
- **Observación para la 003:** sembrados de noche en Ecuador (de 19:00 a 24:00), los proyectos de demostración guardan la última medición con la fecha del día siguiente, porque el seeder toma el día en UTC. Se ve en la tendencia de `PRY-003`. Se anota en el PR para un `fix/spec-003-…`; no se toca aquí porque los seeders son contrato.

### D-06. Menú principal
- **Hallazgo:** el enlace «Cuadro de mando» solo aparecía en las pantallas del cuadro de mando (cada una lo añadía con `@push('menu')`), y la biblioteca de lecciones aprendidas (spec 009) no estaba en el menú. Incumple las heurísticas 4 (consistencia) y 6 (reconocer antes que recordar).
- **Decisión:** el layout (archivo compartido de la 012) añade «Cuadro de mando» (con `@can('viewAny', Proyecto)`), «Lecciones aprendidas» y «Guía de uso» en todas las pantallas. Se quita `cmi/partes/menu.blade.php` y sus siete `@include` (área `Cmi`, de Davide). El `@stack('menu')` se mantiene para futuras specs.

### D-07. Guía de uso
- **Decisión:** contenido fijo en `app/Services/Demo/guia-de-uso.json`, que `App\Services\Demo\GuiaDeUso` convierte en objetos (secciones con pasos; un paso puede nombrar una ruta sin parámetros y si es solo del Superadmin), una pantalla `/guia` con la guía del propio rol y un enlace a la del otro, y el mismo texto en `docs/guia-de-uso.md`. `GuiaDeUsoTest` comprueba que el documento tiene todas las secciones y que todas las rutas citadas existen. Sin Policy: cualquier persona con sesión puede leer cualquiera de las dos guías; los enlaces solo aparecen si la persona puede abrir la pantalla.
- **Justificación:** la heurística 10 pide ayuda en contexto; `prompt.md` §9.4 pide la guía como entregable. Contenido fijo junto al código: no hace falta editarlo desde la aplicación y así se prueba. En un JSON y no en PHP porque SonarQube contaba como líneas duplicadas los 31 `new PasoGuia(...)` seguidos (el Quality Gate admite un 3 %).
- **Alternativas descartadas:** convertir el Markdown a HTML en la pantalla (no usaría los componentes del sistema de diseño ni sabría qué enlaces mostrar a cada rol); guardar la guía en MongoDB (nadie necesita editarla).

### D-08. Resumen de la portada (observación de la 010)
- **Decisión:** no se añade caché. Según la revisión de la 010 (research D-10), la portada calcula el resumen del cuadro de mando con un número fijo de consultas, y la prueba de carga de la spec 011, que entra en la portada con los cuatro usuarios, da una p95 de 46,8 ms en el entorno temporal (PR #16, `docs/trazabilidad.md` R-7.4).
- **Justificación:** una caché añadiría invalidación en cada cambio de 6 specs para ahorrar milisegundos.

### D-09. Migas de pan del gerente
- **Hallazgo (gravedad 1, cosmético):** las migas empiezan por «Portafolio» también para el gerente, cuyo menú dice «Mis proyectos». Está escrito en 28 vistas de cinco specs.
- **Decisión:** no se corrige aquí. Se propone en el informe un PR del sistema de diseño en el que `x-ui.migas` cambie la etiqueta de `proyectos.index` según el rol, sin tocar las vistas.

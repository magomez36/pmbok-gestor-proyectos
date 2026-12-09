# Informe de la auditoría de UX y accesibilidad

**Spec**: 012 · **Fecha**: 2026-12-09 · **Versión revisada**: `main` en `4c7dda1` (specs 001 a 011 integradas) más los cambios de esta rama · **Método**: [research D-01](research.md#d-01-método-de-la-auditoría)

Gravedad según Nielsen: **0** no es un problema · **1** cosmético · **2** menor · **3** mayor · **4** catastrófico.

## 1. Resumen

| | Resultado |
|---|---|
| Revisión automática (axe-core, WCAG 2.0/2.1/2.2 A y AA y buenas prácticas) | **0 incumplimientos** en 279 pantallas de 123 tipos × 5 combinaciones = 1 395 análisis |
| Reflujo a 320 px (WCAG 1.4.10) | 4 tipos de pantalla desbordaban → **corregido** (§4, H-01) |
| Recorrido con teclado (orden, foco visible, sin trampas) | **0 problemas** en las 279 pantallas (§3.2) |
| Errores de JavaScript y respuestas 404/5xx | 0 |
| Heurísticas de Nielsen | 3 hallazgos de gravedad 2 → **corregidos**; 2 de gravedad 1 → propuestos (§4) |

## 2. Alcance

- **Usuarios**: `pmo@` (Superadmin) y `gerente1@`, `gerente2@` y `gerente3@pmbok.local`, que juntos abren los cinco proyectos de demostración: uno por fase, uno en pausa y uno cerrado.
- **Pantallas**: todas las alcanzables desde la portada siguiendo enlaces (listados, detalles, formularios de alta y edición, confirmaciones, cuadros de mando, configuración, bitácora, biblioteca, guía). Sin las descargas ni el catálogo del sistema de diseño.
- **Condiciones**: modo claro y oscuro a 1440 px (escritorio) y 768 px (tableta), y modo claro a 320 px (reflujo).
- **Herramientas**: `tests/Accesibilidad/auditoria.mjs` (Playwright 1.65.2 con Chromium y axe-core 4.14) y revisión manual sobre capturas de página completa de cada tipo de pantalla.

## 3. Resultados de la revisión automática

### 3.1 axe-core y reflujo

Ejecución local del 2026-12-09 contra una base con los datos de demostración recién sembrados:

```text
279 pantallas (123 tipos) × 5 combinaciones = 1395 análisis en 315 s.
✓ Sin problemas de accesibilidad.
```

Antes de la corrección H-01, la misma revisión a 320 px marcaba desplazamiento horizontal en la portada del Superadmin (438 px de ancho), el estado del sistema (348 px), la ficha de un interesado (348 px) y el detalle de un proyecto en Ejecución (496 px).

### 3.2 Teclado

Con `TECLADO=1` el script recorre cada pantalla con Tab y comprueba que cada control visible recibe el foco, con contorno visible y en el orden del documento, y que el foco sale de la página (sin trampas).

```text
279 pantallas (123 tipos) × 1 combinaciones = 279 análisis en 239 s.
✓ Sin problemas de accesibilidad.
```

Todos los controles visibles reciben el foco en el orden del documento, con el contorno del token `foco`, y no hay trampas. La primera pasada marcó 4 pantallas, que eran un falso positivo del script: la de eliminar un interesado que está en el plan de comunicaciones, que abre con el resumen de errores, y la confirmación de desactivar un usuario. En las dos el foco empieza, a propósito, en el resumen de errores o en «Cancelar» (`autofocus`: el lector de pantalla anuncia el error o la pregunta, y la opción segura es la primera), y el script tabulaba desde ahí. Ahora el recorrido empieza por el principio de la página.

## 4. Hallazgos

| Id | Dónde | Heurística o criterio | Gravedad | Estado |
|---|---|---|---|---|
| H-01 | Portada del Superadmin, estado del sistema, ficha del interesado, detalle del proyecto | WCAG 1.4.10 Reflujo | 3 | ✅ Corregido: reglas de `app.css` por debajo de 40rem ([research D-04](research.md#d-04-reflujo-a-320-px-wcag-1410)) |
| H-02 | Menú principal | H4 Consistencia y estándares | 2 | ✅ Corregido: «Cuadro de mando» solo salía en las pantallas del cuadro de mando; ahora está en todas ([D-06](research.md#d-06-menú-principal)) |
| H-03 | Menú principal | H6 Reconocer antes que recordar | 2 | ✅ Corregido: la biblioteca de lecciones aprendidas no tenía enlace en el menú ([D-06](research.md#d-06-menú-principal)) |
| H-04 | Toda la aplicación | H10 Ayuda y documentación | 2 | ✅ Corregido: no había ayuda; ahora «Guía de uso» por rol en el menú ([D-07](research.md#d-07-guía-de-uso)) |
| H-05 | Migas de pan del gerente | H4 Consistencia y estándares | 1 | Propuesto: empiezan por «Portafolio» aunque su menú dice «Mis proyectos». PR del sistema de diseño en `x-ui.migas` ([D-09](research.md#d-09-migas-de-pan-del-gerente)) |
| H-06 | Tendencias de los proyectos de demostración sembrados de noche | H1 Visibilidad del estado del sistema | 1 | Propuesto: la última medición queda con la fecha del día siguiente. `fix/spec-003-…` en el seeder ([D-05](research.md#d-05-datos-de-demostración)) |

## 5. Las 10 heurísticas de Nielsen

| # | Heurística | Cómo la cumple la aplicación | Hallazgos |
|---|---|---|---|
| H1 | Visibilidad del estado del sistema | Barra de fases con la fase actual y qué falta para avanzar en todas las pantallas del proyecto; avisos de éxito anunciados (`role="status"`); botón «cargando» con `aria-busy` al enviar; semáforos con texto e icono, no solo color; «Solo lectura» explicado cuando una fase no admite cambios | H-06 |
| H2 | Relación con el mundo real | Vocabulario del PMBOK 7 en español (acta de constitución, línea base, valor ganado, interesados, dominios de desempeño); siglas con su nombre («Desempeño del costo (CPI)»); fechas en la zona de Ecuador y dinero en dólares con formato local | — |
| H3 | Control y libertad del usuario | Enlaces de cancelar y volver en los formularios; migas de pan; retroceder de fase con motivo; cambios de la línea base mediante solicitudes, sin perder el historial | — |
| H4 | Consistencia y estándares | Un sistema de diseño con tokens y componentes únicos; todas las pantallas empiezan por el mismo encabezado; el CI rechaza colores escritos a mano | H-02 (corregido), H-05 |
| H5 | Prevención de errores | Confirmación antes de cada acción destructiva o irreversible; el motor de fases no deja avanzar con entregables pendientes; reglas que impiden borrar lo que está en uso (por ejemplo, un interesado en el plan de comunicaciones); fechas y cifras validadas | — |
| H6 | Reconocer antes que recordar | Accesos rápidos en la portada y en el detalle de cada proyecto; navegación secundaria en cada fase; valores de catálogo en listas, no texto libre | H-03 (corregido) |
| H7 | Flexibilidad y eficiencia | Filtros en el portafolio, la bitácora y la biblioteca; enlace «Saltar al contenido»; exportación a PDF y Excel; tareas creadas de una vez desde el cronograma | — |
| H8 | Diseño estético y minimalista | Una acción principal por pantalla, tarjetas y tablas con su título, estados vacíos con una sola frase de qué hacer | — |
| H9 | Ayudar a reconocer y corregir errores | Resumen de errores con enlaces a cada campo y error junto al campo (`aria-invalid` y `aria-describedby`); mensajes en español que dicen cómo resolverlo | — |
| H10 | Ayuda y documentación | Guía de uso por rol en la aplicación y en `docs/guia-de-uso.md`; descripciones bajo el título de cada pantalla | H-04 (corregido) |

## 6. Criterios WCAG 2.2 AA que no decide una herramienta

| Criterio | Comprobación | Resultado |
|---|---|---|
| 1.3.1 Información y relaciones | Encabezado único por pantalla, tablas con `caption` y `th` con ámbito, listas de datos `dl`, landmarks | ✅ (axe y tests estructurales de cada spec) |
| 1.4.3 / 1.4.11 Contraste | Tokens con AA comprobado en los dos modos, también en los degradados (`ModoOscuroTest`); axe en claro y oscuro | ✅ |
| 1.4.10 Reflujo | Revisión a 320 px | ✅ tras H-01 |
| 2.1.1 / 2.1.2 Teclado, sin trampas | Recorrido con Tab de cada pantalla (§3.2) | ✅ |
| 2.4.3 Orden del foco | El orden del Tab sigue el del documento (§3.2) | ✅ |
| 2.4.7 Foco visible | Contorno con el token `foco` en todos los controles (§3.2) | ✅ |
| 2.4.11 Foco no oculto (mínimo) | No hay cabeceras ni pies fijos que tapen el foco | ✅ |
| 2.5.8 Tamaño del objetivo (mínimo) | Botones, enlaces del menú y de las tablas con al menos 44 px de alto (`min-h-11`) | ✅ |
| 3.2.6 Ayuda coherente | «Guía de uso» en el mismo lugar del menú en todas las pantallas | ✅ tras H-04 |
| 3.3.1 / 3.3.3 Identificación y sugerencia de errores | Resumen y error en línea con la corrección | ✅ |
| 3.3.7 Entrada redundante | Los formularios de edición llegan rellenos; nada se pide dos veces en un mismo proceso | ✅ |
| 3.3.8 Autenticación accesible (mínimo) | Inicio de sesión con correo y contraseña, `autocomplete` para el gestor de contraseñas, se puede pegar; sin pruebas cognitivas | ✅ |
| 2.3.3 / movimiento | Animaciones de 300 ms como mucho y desactivadas con `prefers-reduced-motion` (`MovimientoTest`) | ✅ |

## 7. Límites conocidos

- El PDF exportado no lleva etiquetas de accesibilidad (Dompdf, research D-06 de la 010); la pantalla y el Excel tienen los mismos datos.
- La revisión no envía formularios: los estados de error se comprobaron en la verificación de cada spec y con sus tests estructurales.
- axe-core no sustituye a una prueba con lectores de pantalla y personas reales, que queda fuera del alcance del taller.

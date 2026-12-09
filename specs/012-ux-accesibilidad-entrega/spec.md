# Especificación: Auditoría de UX y accesibilidad, demo y documentación

**Rama**: `feature/spec-012-ux-accesibilidad-entrega`

**Carpeta**: `specs/012-ux-accesibilidad-entrega`

**Creada**: 2026-12-09

**Estado**: Implementada, pendiente de la revisión de Davide y de Manuel

**Entrada**: descripción de `plan.md` §4 (spec 012): "Antes de la entrega final necesitamos garantizar que la aplicación es fácil de usar y accesible: evaluarla con las heurísticas de Nielsen y con WCAG 2.2 nivel AA y corregir lo encontrado (contraste, navegación por teclado, etiquetas, foco visible, mensajes de error y estados vacíos). También necesitamos datos de demostración con un Superadmin, tres gerentes y cinco proyectos en distintas fases y estados de salud, una guía breve de uso para cada rol y la documentación de instalación, arquitectura y modelo de datos."

## Clarifications

### Session 2026-12-09

Propuestas del agente en modo autónomo: en cada pregunta se adoptó la opción recomendada. Davide las revisa en el PR.

- Q: ¿Qué pantallas entran en la auditoría? → A: Todas las que un usuario de demostración alcanza siguiendo enlaces, con los cuatro usuarios, salvo el catálogo del sistema de diseño (lo revisa su propio PR) y las descargas. Una muestra de cada tipo de pantalla por usuario.
- Q: ¿En qué condiciones? → A: Modo claro y oscuro, 1440 y 768 px (escritorio y tableta, `prompt.md` §5) y además 320 px, porque WCAG 2.2 AA incluye el criterio 1.4.10 "Reflujo".
- Q: ¿Qué cuenta como fallo de la revisión automática? → A: Cualquier incumplimiento de axe-core en las reglas WCAG 2.0, 2.1 y 2.2 A y AA y en sus buenas prácticas, cualquier desplazamiento horizontal de la página, un error de JavaScript o una respuesta 404 o 5xx. El criterio del plan ("sin errores críticos") queda superado: no se admite ninguno.
- Q: ¿La revisión automática va en el CI? → A: Sí, en cada PR, contra el entorno temporal de la spec 011, que ya tiene la imagen de producción y los usuarios de demostración. Así se cumple lo que la spec 001 dejó para esta (research D-13 de la 001).
- Q: ¿Se crean datos de demostración nuevos? → A: No. Los usuarios de la 002 y los proyectos de la 003 ya cumplen el enunciado y los usa también el entorno desplegado. Esta spec comprueba con tests que enseñan todos los estados y que cada pantalla de cada proyecto abre.
- Q: ¿Dónde está la guía de uso? → A: En la aplicación (heurística 10 de Nielsen: ayuda en contexto) y en `docs/guia-de-uso.md` (entregable de `prompt.md` §9.4), con un test que mantiene las dos iguales.
- Q: ¿Se cambian componentes del sistema de diseño? → A: No (diseño congelado, `AGENTS.md`). Lo que necesita un componente queda propuesto en el informe; esta spec solo toca el layout y `app.css`, que la tabla de propiedad le asigna.

## Escenarios de usuario y pruebas *(obligatorio)*

Los usuarios son los dos roles de la spec 002: el **Superadmin** y el **gerente de proyecto**. Además, el **equipo** (y el profesor que evalúa) necesita la documentación de entrega.

### Historia 1 - Usar toda la aplicación con teclado, lector de pantalla y cualquier ancho (Prioridad: P1)

Cualquier persona puede usar todas las pantallas con teclado, con lector de pantalla, en modo claro u oscuro y en escritorio, tableta o una ventana estrecha.

**Por qué esta prioridad**: es un criterio de aceptación de `prompt.md` §8 ("La aplicación pasa una revisión de accesibilidad WCAG 2.2 AA").

**Prueba independiente**: ejecutar la revisión automática (`npm run accesibilidad`) contra la aplicación con los datos de demostración.

**Escenarios de aceptación**:

1. **Dados** los datos de demostración, **cuando** se ejecuta la revisión, **entonces** ninguna pantalla tiene incumplimientos de axe-core en ninguna de las condiciones.
2. **Dada** una pantalla con un texto largo sin espacios o una insignia larga, **cuando** se ve a 320 px, **entonces** no hay desplazamiento horizontal de la página.
3. **Dada** cualquier pantalla, **cuando** se recorre con Tab, **entonces** todos los controles reciben el foco, en orden y con contorno visible.
4. **Dado** un PR, **cuando** se ejecuta el CI, **entonces** la revisión corre contra el entorno temporal y el PR falla si encuentra un problema.

### Historia 2 - Saber qué hacer en cada rol (Prioridad: P1)

Quien entra por primera vez encuentra, desde cualquier pantalla, una guía breve de su rol y llega a las secciones principales sin buscarlas.

**Por qué esta prioridad**: es un entregable de `prompt.md` §9.4 y la heurística 10 de Nielsen.

**Prueba independiente**: entrar con cada rol y abrir «Guía de uso» desde el menú.

**Escenarios de aceptación**:

1. **Dado** el Superadmin, **cuando** abre la guía, **entonces** ve sus tareas en orden con enlaces a Usuarios, Portafolio, Cuadro de mando, Indicadores, Catálogos y Bitácora.
2. **Dado** un gerente, **cuando** abre la guía, **entonces** ve sus tareas por fase y no recibe enlaces a pantallas que no puede abrir.
3. **Dado** cualquier usuario, **cuando** está en cualquier pantalla, **entonces** el menú ofrece el cuadro de mando, la biblioteca de lecciones aprendidas y la guía, y marca la sección actual.
4. **Dados** los datos de demostración, **cuando** un usuario abre la guía, **entonces** ve un recorrido con los proyectos de demostración que puede abrir y lo que enseña cada uno.

### Historia 3 - Demostrar todos los estados con un comando (Prioridad: P2)

El equipo levanta la demostración con un solo comando y enseña todas las fases y los tres colores de salud.

**Por qué esta prioridad**: criterio de `prompt.md` §8 y entregable §9.4; los datos ya existen, falta garantizarlos.

**Prueba independiente**: `php artisan db:seed` en una base vacía y abrir el portafolio.

**Escenarios de aceptación**:

1. **Dada** una base vacía, **cuando** se ejecuta `db:seed`, **entonces** hay 1 Superadmin, 3 gerentes con proyectos y 5 proyectos, uno por fase, uno en pausa y uno cerrado.
2. **Dados** esos datos, **cuando** el Superadmin abre el cuadro de mando, **entonces** hay proyectos en verde, amarillo y rojo.
3. **Dado** cada proyecto, **cuando** su gerente o el Superadmin abre cualquiera de sus pantallas, **entonces** no hay errores ni páginas no encontradas.

### Historia 4 - Entregar la documentación (Prioridad: P2)

El profesor y el equipo encuentran en el repositorio la instalación, la arquitectura, el modelo de datos y la guía de uso.

**Por qué esta prioridad**: entregables de `prompt.md` §9.1, §9.2 y §9.4.

**Prueba independiente**: seguir el README desde un clon limpio.

**Escenarios de aceptación**:

1. **Dado** el README, **cuando** se lee, **entonces** explica la instalación con Docker Compose, las variables de entorno, los usuarios de prueba y enlaza la guía, la arquitectura, el modelo de datos y la accesibilidad.
2. **Dado** `docs/arquitectura.md`, **cuando** se lee, **entonces** tiene los diagramas de contexto, capas, áreas y CI/CD.
3. **Dado** `docs/modelo-de-datos.md`, **cuando** se lee, **entonces** tiene todas las colecciones con lo que embeben, lo que referencian y sus índices.

### Casos límite

- Entorno sin datos de demostración (producción real): la guía no muestra el recorrido.
- Un gerente que lee la guía del Superadmin: la ve como referencia, con un aviso y sin enlaces a pantallas que no puede abrir.
- Un rol inventado en la dirección de la guía: error de validación y vuelta a la guía propia.
- Pantallas de proyectos cerrados o en solo lectura: la revisión las incluye; sus formularios redirigen o responden 403 con explicación, nunca 404 ni 500.

## Requisitos *(obligatorio)*

### Requisitos funcionales

- **FR-001**: El equipo DEBE poder ejecutar con un comando una revisión automática de accesibilidad que recorra todas las pantallas alcanzables por los cuatro usuarios de demostración.
- **FR-002**: La revisión DEBE comprobar las reglas WCAG 2.0, 2.1 y 2.2 A y AA y las buenas prácticas de axe-core, en modo claro y oscuro y a 1440, 768 y 320 px, y DEBE fallar con cualquier incumplimiento.
- **FR-003**: La revisión DEBE fallar también si una página obliga a desplazarse en horizontal, si hay un error de JavaScript o si una pantalla responde 404 o 5xx, y DEBE dejar el detalle en un archivo JSON.
- **FR-004**: El CI DEBE ejecutar la revisión en cada PR contra el entorno temporal y el job `calidad` DEBE fallar si la revisión falla.
- **FR-005**: El menú principal DEBE ofrecer en todas las pantallas el cuadro de mando, la biblioteca de lecciones aprendidas y la guía de uso.
- **FR-006**: El menú DEBE marcar la sección actual con `aria-current="page"`.
- **FR-007**: Ninguna pantalla DEBE obligar a desplazarse en horizontal a 320 px; las tablas se desplazan dentro de su región.
- **FR-008**: La aplicación DEBE ofrecer una guía de uso del rol de la persona, por secciones y pasos en orden.
- **FR-009**: La guía DEBE enlazar solo a las pantallas que la persona puede abrir y DEBE permitir leer la guía del otro rol como referencia.
- **FR-010**: Con los datos de demostración cargados, la guía DEBE proponer un recorrido con los proyectos de demostración que la persona puede abrir y lo que enseña cada uno.
- **FR-011**: `db:seed` DEBE dejar 1 Superadmin, 3 gerentes y 5 proyectos en las cinco fases, con uno en pausa, uno cerrado y los tres colores de salud.
- **FR-012**: Cada pantalla de cada proyecto de demostración DEBE abrir sin errores con su gerente y con el Superadmin.
- **FR-013**: El repositorio DEBE incluir la guía de uso por rol, el diagrama de arquitectura, el modelo de datos y un README con la instalación, las variables de entorno, los usuarios de prueba y cómo repetir la revisión de accesibilidad.
- **FR-014**: El equipo DEBE tener un informe de la auditoría con las 10 heurísticas de Nielsen y los criterios WCAG 2.2 AA que no comprueba una herramienta, con lo encontrado, su gravedad y su corrección.

### Entidades clave

- **Guía de uso**: secciones por rol con sus pasos; un paso puede enlazar a una pantalla sin parámetros. No se guarda: es contenido fijo (data-model.md).
- **Resultado de la revisión**: JSON con el resumen y los problemas de cada pantalla (contracts/auditoria-accesibilidad.md).

## Criterios de éxito *(obligatorio)*

- **SC-001**: La revisión automática termina sin problemas en todas las pantallas alcanzables (al menos 120 tipos de pantalla) en las cinco combinaciones.
- **SC-002**: El recorrido con teclado no encuentra controles sin foco, sin contorno o fuera de orden.
- **SC-003**: Desde cualquier pantalla se llega a la guía, al cuadro de mando y a la biblioteca con un clic.
- **SC-004**: Con una base vacía, un solo `db:seed` deja todos los estados de la demostración.
- **SC-005**: Los requisitos R-5.1, R-5.2, R-5.3, R-5.5, R-5.6, R-8.6, R-8.7, R-9.1, R-9.2 y R-9.5 de `docs/trazabilidad.md` quedan cumplidos con su evidencia.

## Supuestos

- Los datos de demostración de las specs 002 y 003 no cambian en esta spec (son contratos).
- El catálogo del sistema de diseño (`/sistema-de-diseno`) lo revisa su propio PR.
- El PDF exportado (spec 010) no es accesible por limitación de Dompdf (research D-06 de la 010); la pantalla y el Excel son la alternativa.

## Fuera de alcance

- Cambios de aspecto o de componentes del sistema de diseño (PR propio de Manuel).
- Una auditoría con usuarios reales o con lectores de pantalla concretos más allá de la estructura que comprueba axe.

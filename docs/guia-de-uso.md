# Guía de uso por rol

Guía breve para las dos personas que usan la aplicación (spec 012, `prompt.md` §9.4). La misma guía está dentro de la aplicación en **Guía de uso** (`/guia`), en el menú principal de cualquier pantalla, con enlaces directos a cada pantalla. Si cambias una de las dos, cambia la otra: `tests/Feature/Demo/GuiaDeUsoTest.php` comprueba que tienen las mismas secciones.

Hay dos roles (spec 002):

| Rol | Quién es | Qué ve |
|---|---|---|
| **Superadmin** | Líder de la PMO | Todo el portafolio en modo lectura, los usuarios, la configuración y la bitácora |
| **Gerente de proyecto** | Responsable de uno o varios proyectos | Solo los proyectos que tiene asignados; los gestiona de principio a fin |

## Usuarios de prueba

Con los datos de demostración (`docker compose exec app php artisan db:seed`, solo en local), la contraseña de todos es `Pmbok2026!`. En el entorno desplegado los correos son los mismos y la contraseña es la de `DEMO_CONTRASENA` ([README](../README.md#entorno-desplegado-y-monitoreo)).

| Rol | Persona | Correo | Proyectos |
|---|---|---|---|
| Superadmin | Laura Méndez | `pmo@pmbok.local` | Todos, en lectura |
| Gerente de proyecto | Carlos Ruiz | `gerente1@pmbok.local` | `PRY-001` y `PRY-004` |
| Gerente de proyecto | Ana Torres | `gerente2@pmbok.local` | `PRY-002` y `PRY-005` |
| Gerente de proyecto | Diego Paredes | `gerente3@pmbok.local` | `PRY-003` |

## Superadmin

### Preparar el portafolio

1. En **Usuarios**, crea la cuenta de cada gerente de proyecto con su correo; recibirá un enlace para elegir su contraseña.
2. En **Portafolio → Nuevo proyecto**, da de alta cada proyecto con su código, sus fechas y su gerente. Solo el Superadmin crea proyectos y cambia el gerente.
3. En **Entregables por fase**, revisa qué entregables son obligatorios en cada fase. Un proyecto no avanza mientras falte uno obligatorio.

### Seguir el portafolio

Ves todos los proyectos en modo lectura: no cambias su contenido, eso lo hace su gerente.

1. Abre el **Cuadro de mando** del portafolio: ranking de salud, proyectos en rojo, reparto por fase y presupuesto total frente al ejecutado.
2. Filtra el **Portafolio** por fase, gerente o estado y abre el detalle de cualquier proyecto para ver su fase y qué le falta.
3. Descarga el cuadro de mando en PDF o en Excel con los botones de su encabezado.

### Configurar los indicadores y los catálogos

Las metas, los umbrales y los catálogos son comunes a todos los proyectos.

1. Desde el cuadro de mando, en **Indicadores**, ajusta la meta y los umbrales del semáforo de cada uno de los 14 indicadores; el cambio se ve al momento en los cuadros de mando.
2. En **Catálogos**, añade, renombra o desactiva valores: tipos de riesgo, categorías de presupuesto, tipos de costo y categorías de lecciones.

### Controlar y aprender

1. Consulta en la **Bitácora** quién hizo qué y cuándo, con los valores anteriores y nuevos; fíltrala por persona, acción o fecha.
2. Busca en **Lecciones aprendidas** las lecciones de los proyectos cerrados.
3. Comprueba la versión y la conexión con la base de datos en **Estado del sistema**.

## Gerente de proyecto

### Empezar

Solo ves los proyectos que tienes asignados. La barra de fases de cada proyecto dice en qué fase está y qué falta para avanzar.

1. Abre **Mis proyectos** y entra en el que vas a trabajar; sus pantallas están en «Accesos del proyecto».
2. Cuando la fase tenga sus entregables obligatorios, usa el botón «Pasar a…» del detalle del proyecto y registra la aprobación con su comentario.

### Inicio

1. Redacta el acta de constitución: objetivo, justificación, alcance, presupuesto y fechas preliminares, sponsor, supuestos y restricciones.
2. Registra la aprobación del sponsor en el acta.
3. Registra a los interesados con su poder, su interés y su estrategia; la matriz de poder e interés se dibuja sola.

### Planificación

1. Elige el enfoque (predictivo, ágil o híbrido) y descompón el alcance en una EDT o en un backlog.
2. Construye el cronograma con dependencias e hitos (vista de Gantt) y el presupuesto por partidas.
3. Define el equipo y la matriz RACI, los riesgos con su severidad, el plan de comunicaciones y los criterios de calidad y aceptación.
4. Aprueba la planificación: las líneas base quedan congeladas y solo cambian con una solicitud de cambio aprobada.

### Ejecución

1. Mueve las tareas por el tablero y actualiza su avance.
2. Registra las horas y los demás costos reales, los hitos cumplidos y los incidentes.
3. Presenta los entregables al cliente y registra si los acepta o los rechaza con su motivo.

### Seguimiento y control

1. Calcula el valor ganado en una fecha de corte (PV, EV, AC, CPI, SPI, EAC…) y guarda la medición.
2. Tramita los cambios como solicitudes con su análisis de impacto; al aprobarlas se crea una versión nueva de la línea base.
3. Actualiza el estado de los riesgos y registra las lecciones aprendidas a medida que surgen.

### Cierre

1. Comprueba la aceptación de todos los entregables y que no queden cambios pendientes.
2. Genera el informe final frente a las líneas base y consolida las lecciones aprendidas.
3. Registra la aprobación del cierre: el proyecto queda archivado en solo lectura y sus lecciones pasan a **Lecciones aprendidas**.

### Cuadro de mando

1. Abre el **Cuadro de mando** de tus proyectos y el de cada proyecto: las cuatro perspectivas con su meta, su semáforo y su tendencia.
2. Registra la satisfacción del sponsor desde el cuadro de mando del proyecto y descárgalo en PDF o en Excel.

## Para moverte mejor

- La barra de fases, arriba de cada pantalla de un proyecto, dice en qué fase está y qué falta para avanzar.
- Las migas de pan, encima del título, te devuelven a la pantalla anterior.
- Con el teclado: `Tab` recorre los enlaces y los botones; al entrar, el primer `Tab` ofrece «Saltar al contenido».
- El botón del sol y la luna, junto a «Cerrar sesión», cambia entre el modo claro y el oscuro.
- Antes de borrar o de una decisión que no se puede deshacer, la aplicación siempre pide confirmación.

## Recorrido con los datos de demostración

| Proyecto | Fase | Qué enseña |
|---|---|---|
| `PRY-001` Portal de admisiones en línea | Inicio | Falta el acta aprobada, así que no puede avanzar. Muestra qué falta para pasar de fase |
| `PRY-002` App móvil de bienestar estudiantil | Planificación | Todo listo para pasar a Ejecución: enfoque, cronograma, presupuesto, riesgos y líneas base |
| `PRY-003` Sistema de gestión de laboratorios | Ejecución | Sobrecosto: semáforo en rojo, tablero de tareas, horas, costos e incidentes |
| `PRY-004` Migración del ERP académico | Seguimiento y control | En pausa: retraso, una solicitud de cambio pendiente y el historial de líneas base |
| `PRY-005` Plataforma de biblioteca digital | Cerrado | Informe final, lecciones consolidadas y archivo en solo lectura |

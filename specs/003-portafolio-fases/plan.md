# Plan de implementación: Portafolio, motor de fases y contratos del dominio

**Rama**: `feature/spec-003-portafolio-fases` | **Fecha**: 2026-12-06 | **Spec**: [spec.md](spec.md)

**Entrada**: especificación de `specs/003-portafolio-fases/spec.md` y prompt base de `plan.md` §5 con las decisiones técnicas de Manuel para la 003.

## Resumen

Se añade el portafolio de proyectos (alta, edición, cambio de gerente, pausa y listado filtrable) sobre la regla de acceso de la 002, que pasa a aplicarse al modelo `Proyecto` real (R-8.1). Se construye un **motor de fases genérico**: cinco fases en orden, entregables por fase configurables por el Superadmin (catálogo inicial sembrado en todos los entornos), paso de fase y retroceso que realiza el gerente asignado registrando la aprobación obtenida (fecha, nombre y rol de quien aprobó y comentario), cierre del proyecto, el Superadmin en modo lectura (`prompt.md` §2) e indicador de progreso reutilizable en `@section('progreso-ciclo')`. Se publican los **contratos del dominio** del ADR 0001: 25 modelos de MongoDB con sus factories, índices y datos de demostración (5 proyectos coherentes en fases y salud distintas), la interfaz `ServicioIndicadores` (EVM y KPIs) sin implementar con un doble de prueba, y la guía `docs/contratos.md`. Además, el CI falla si el PR introduce cualquier issue nuevo de SonarQube y lo muestra en el comentario. Decisiones en [research.md](research.md).

## Contexto técnico

**Lenguaje/versión**: PHP 8.4 (spec 001).

**Dependencias principales**: Laravel 13.45, `mongodb/laravel-mongodb` 5.12.2, Tailwind CSS 4 + Vite. **Sin dependencias nuevas** de Composer ni de npm.

**Almacenamiento**: MongoDB 8 (réplica de un nodo, transacciones). 25 colecciones nuevas con sus índices creados por migraciones y el catálogo inicial sembrado por una migración de datos ([data-model.md](data-model.md)).

**Tests**: Pest 5 con `TruncaMongo` (002, D-24). Tests de autorización sobre el modelo real, del motor (cada regla y la concurrencia), de las factories y de la coherencia de los datos de demostración (recalculando PV, EV y AC con la regla de referencia), de los índices (`explain`) y del doble de indicadores (fórmulas EVM).

**Plataforma**: la de la 001 y la 002 (Docker Compose en local; GitHub Actions + SonarQube Cloud en CI).

**Tipo de proyecto**: aplicación web monolítica MVC (Laravel).

**Objetivos de rendimiento**: primera página del portafolio filtrada con 1 000 proyectos < 2 s (SC-004): el test comprueba con `explain` que cada filtro usa un índice; el tiempo se mide en la verificación manual (como D-29 de la 002).

**Restricciones**: diseño visual congelado (solo componentes y tokens existentes); sin transacciones anidadas (`EntregablesDeFase::completar/reabrir` participan en la transacción de quien llama); sin pantallas ni reglas de negocio para la información de los contratos; ninguna spec escribe el estado del ciclo de vida del proyecto salvo el motor; no se registra implementación de `ServicioIndicadores` (la 008).

**Alcance**: 17 rutas, 4 controladores, 7 Form Requests, 2 Policies, 6 Services (+ objetos de valor), 25 modelos, ~23 enums, 1 trait, 25 factories, 2 seeders, 3 migraciones, 1 interfaz con 3 objetos de valor, 1 doble de prueba, ~10 vistas, 1 comando de calidad.

## Constitution Check

*Puerta: se evalúa antes de la fase 0 y se revisa después de la fase 1.*

| Principio | Cómo se cumple en la 003 | Estado |
|---|---|---|
| I. Marco PMBOK 7 | Cinco fases en orden sin saltos; entregables con uno o más de los 8 dominios de desempeño (R-3.2); no se avanza sin los obligatorios y una aprobación con fecha, responsable y comentario (D-01, D-13). Catálogo inicial tomado de `prompt.md` §3, sin procesos de la 6.ª edición. | ✅ |
| II. Aislamiento por proyecto | `ProyectoPolicy` extiende `PoliticaDeProyecto`; listados con `limitarConsulta`; 404 para proyectos ajenos; tests de la matriz completa sobre el modelo real, incluido R-8.1 (D-14). Los modelos de contrato implementan `AsignadoAGerente` (D-15). | ✅ |
| III. Trazabilidad | Cada acción en una transacción con su entrada de auditoría (catálogo en data-model); historial de fases de solo añadir; líneas base versionadas e inmutables por diseño (data-model). | ✅ |
| IV. Test-first | `tasks.md` pone los tests antes de cada pieza; cobertura ≥ 80 % en `Services/Portafolio` y `Policies/Portafolio`; los casos EVM del doble se comprueban con las fórmulas (D-17). | ✅ |
| V. Calidad continua | El pipeline gana el check "0 issues nuevos de SonarQube" y su fila en el comentario (D-24). | ✅ |
| VI. Usabilidad y accesibilidad | Solo componentes del sistema de diseño (D-21), indicador de progreso en todas las pantallas del proyecto (D-20), confirmación antes del retroceso y del cierre, estados vacíos, errores en línea; verificación con axe y teclado en la fase B. | ✅ |
| VII. MVC simple | Controllers delgados, Policies, Form Requests y Services. Sin dependencias. Las capas nuevas son las que pide el ADR 0001 (`app/Contracts/`) y un trait de modelo; justificadas en D-06 y D-15. Modelo de documentos documentado (data-model). | ✅ |
| VIII. Specs pequeñas | Es la spec más grande de la Ola 1 (aceptado en el ADR 0001 como cuello de botella). Valor demostrable con los seeders: portafolio, paso de fase y aislamiento. Ciclo completo de Spec Kit. | ✅ con justificación (Complexity Tracking) |
| IX. Trabajo paralelo por contratos | Publica los contratos; la tabla de propiedad de archivos se completa para 004-012; archivos de otras specs declarados (D-26), todos de Manuel. | ✅ |
| X. Verificación obligatoria | Fase B: verificación en Docker (portafolio, paso de fase, aislamiento, seeders) y la marca de no verificado (`AGENTS.md`) para lo que no se pueda comprobar. | ✅ |
| XI. Uso responsable de IA | El PR declara el uso de IA. | ✅ |

**Resultado antes de la fase 0**: la puerta se supera; el tamaño de la spec se justifica abajo.
**Resultado después de la fase 1**: se mantiene. El diseño no añade dependencias; los archivos fuera de la fila de la 003 son los de D-26, todos del mismo responsable.

## Estructura del proyecto

### Documentación (de esta spec)

```text
specs/003-portafolio-fases/
├── spec.md
├── plan.md                 # este archivo
├── research.md             # decisiones D-01 a D-27
├── data-model.md           # colecciones, embebido/referencia, índices, catálogos, acciones auditadas
├── quickstart.md           # validación de punta a punta
├── contracts/
│   ├── rutas-http.md                   # rutas, respuestas y pantallas
│   ├── motor-fases.md                  # API del motor y de los entregables (para 004-009)
│   ├── indicadores.md                  # interfaz EVM/KPIs y doble (para 005, 008, 010)
│   └── modelos-y-datos-de-prueba.md    # modelos, factories y seeders (para 004-011)
├── checklists/
│   └── requirements.md
└── tasks.md                # lo genera /speckit-tasks
```

### Código fuente (raíz del repositorio)

★ = nuevo en la 003; ✎ = archivo existente que se modifica.

```text
app/
├── Contracts/Indicadores/            ★ ServicioIndicadores, ValorGanado, KpisProyecto, KpisPortafolio
├── Console/Commands/Calidad/         ★ VerificarIssuesSonarCommand   ✎ ResumenPrCommand
├── Http/
│   ├── Controllers/Portafolio/       ★ ProyectoController, FaseController, EntregableProyectoController,
│   │                                   DefinicionEntregableController
│   └── Requests/Portafolio/          ★ CrearProyectoRequest, ActualizarProyectoRequest, FiltrarProyectosRequest,
│                                       AvanzarFaseRequest, RetrocederFaseRequest,
│                                       ComentarioEntregableRequest, GuardarDefinicionEntregableRequest
├── Http/Controllers/Acceso/InicioController.php  ✎ resumen del portafolio (D-19)
├── Models/                           ★ Proyecto, DefinicionEntregable, EntregableProyecto, Catalogo, IndicadorKpi,
│   │                                   MedicionKpi, ActaConstitucion, Interesado, PlanProyecto, MiembroEquipo,
│   │                                   ElementoAlcance, Actividad, PartidaPresupuesto, AsignacionRaci, Riesgo,
│   │                                   Comunicacion, LineaBase, Tarea, RegistroHoras, CostoReal, Incidente,
│   │                                   EntregableProducto, SolicitudCambio, LeccionAprendida, InformeCierre
│   ├── Concerns/PerteneceAProyecto.php ★
│   └── Enums/                        ★ Fase, EstadoProyecto, DominioDesempeno, ModoCumplimiento, TipoTransicion, …
├── Policies/Portafolio/              ★ ProyectoPolicy, DefinicionEntregablePolicy
├── Providers/AppServiceProvider.php  ✎ Gate::policy de Proyecto y DefinicionEntregable
├── Services/
│   ├── Calidad/                      ✎ LectorSonar, ResultadoPipeline, ResumenPr (issues nuevos, D-24)
│   └── Portafolio/                   ★ GestionProyectosService, ResumenPortafolio, CatalogoEntregablesService
│       └── Fases/                    ★ MotorFases, EntregablesDeFase, CatalogoInicial, EstadoFase,
│                                       EntregableEnFase, ReferenciaEntregable
└── Support/Dinero.php                ★ (D-08)
database/
├── factories/                        ★ una por modelo nuevo
├── migrations/                       ★ 2026_12_06_000001_crear_indices_de_portafolio.php,
│                                       2026_12_06_000002_crear_indices_de_contratos.php,
│                                       2026_12_06_000003_sembrar_catalogo_inicial.php
└── seeders/
    ├── DatabaseSeeder.php            ✎
    └── Portafolio/                   ★ CatalogoInicialSeeder, ProyectosDemostracionSeeder (+ un constructor por proyecto)
resources/views/
├── portafolio/                       ★ proyectos/{index,crear,editar,detalle,avanzar,retroceder}, entregables/{index,crear,editar},
│                                       partes/{progreso-ciclo,…}
├── acceso/panel/{superadmin,gerente}.blade.php  ✎ portada con datos reales
└── layouts/app.blade.php             ✎ menú
routes/web/portafolio.php             ★
tests/
├── Dobles/Indicadores/               ★ ServicioIndicadoresDePrueba, CasosConocidos
├── Feature/Portafolio/               ★
├── Unit/Portafolio/                  ★
├── Feature/Acceso/InicioTest.php     ✎
├── Feature/Calidad/                  ★ VerificarIssuesSonarCommandTest   ✎ ResumenPrCommandTest
├── Unit/Calidad/                     ✎ LectorSonarTest, ResumenPrTest
└── Fixtures/Calidad/                 ★ sonar-issues-*.json
.github/workflows/ci.yml              ✎ issues nuevos de SonarQube (D-24)
docs/contratos.md                     ★ guía para la Ola 2 (D-25)
docs/trazabilidad.md, AGENTS.md, CONTRIBUTING.md, plan.md, CLAUDE.md, README.md  ✎
```

**Decisión de estructura**: la misma de la 001 y la 002 (monolito por áreas). Lo funcional cuelga del área `Portafolio`; los contratos del dominio ocupan las carpetas que `AGENTS.md` asigna a la 003 (`app/Models/`, `app/Contracts/`, `database/`), más `tests/Dobles/` y `app/Support/Dinero.php`, que se añaden a su fila.

## Fase 0: Research

Completado en [research.md](research.md). No queda nada por aclarar. Se comprobó en `vendor/` que `laravel-mongodb` 5.12.2 admite reintentos en `transaction($callback, $attempts)`, `push`/`update` condicionales en el query builder e índices únicos, dispersos y de texto en `Blueprint` (D-12, D-13, D-23).

## Fase 1: Diseño y contratos

- [data-model.md](data-model.md): 25 colecciones con qué se embebe y qué se referencia y por qué, índices, catálogo inicial de entregables, indicadores y valores, transiciones del proyecto y acciones auditadas.
- [contracts/rutas-http.md](contracts/rutas-http.md): rutas, permisos, mensajes y pantallas.
- [contracts/motor-fases.md](contracts/motor-fases.md): `MotorFases`, `EntregablesDeFase`, `EstadoFase` e indicador de progreso, con ejemplos para las specs 004-009.
- [contracts/indicadores.md](contracts/indicadores.md): `ServicioIndicadores`, objetos de valor, doble de prueba y regla de referencia.
- [contracts/modelos-y-datos-de-prueba.md](contracts/modelos-y-datos-de-prueba.md): modelos, factories con sus estados y seeders.
- [quickstart.md](quickstart.md): validación de punta a punta en local.

## Riesgos

| Riesgo | Impacto | Mitigación |
|---|---|---|
| Los contratos anticipan campos que las specs 004-011 necesitarán distintos | PRs de contrato durante la Ola 2 | Campos tomados de `prompt.md` y `plan.md` §4 de cada spec; PRs de contrato pequeños (ADR 0001); `docs/contratos.md` explica cómo pedirlos |
| La spec es grande (25 modelos, motor, pantallas, CI) | Revisión lenta; retraso de la Ola 2 | Commits pequeños por bloque; los contratos van antes que las pantallas para que Valentina y Davide puedan hacer rebase cuanto antes |
| Dos cambios de fase simultáneos (dos pestañas, doble envío) | Se avanzan dos fases | Actualización condicional sobre la fase esperada y `en_curso` + reintentos de la transacción; test de concurrencia simulada (D-10, D-13) |
| La regla de referencia del valor ganado no coincide con la que implemente la 008 | Salud de los datos de prueba distinta a la prevista | Regla documentada en el contrato; si la 008 la cambia, actualiza los seeders en el mismo PR |
| El paso de issues de SonarQube falla si la API no responde | PR bloqueado sin culpa del código | Falla cerrado a propósito (D-24); el comentario dice "no disponible" y basta con relanzar el job |
| Pantalla para editar catálogos (tipos de riesgo) y umbrales (R-2.5) | Requisito de `prompt.md` §2 repartido | Estructura y valores iniciales en la 003; **Manuel asignó a la spec 010** las pantallas de umbrales y de catálogos de valores (punto de control 1, D-22); actualizado en `plan.md` §4 y `docs/trazabilidad.md` |
| `TruncaMongo` vacía el catálogo antes de cada test | Tests del motor sin catálogo | Los tests siembran `CatalogoInicialSeeder` en `beforeEach`; documentado en el contrato |
| La portada y los paneles son de la 002 | Conflictos con otra rama | Mismo responsable; cambio declarado (D-26) |

## Complexity Tracking

| Desviación | Por qué es necesaria | Alternativa más simple descartada porque |
|---|---|---|
| Spec grande (principio VIII: specs pequeñas) | El ADR 0001 hace de la 003 el punto único de contratos para que la Ola 2 trabaje en paralelo | Repartir los contratos entre las specs 004-011 recrea las dependencias en cadena que el ADR elimina |
| Capa `app/Contracts/` (principio VII: sin capas nuevas sin justificar) | La interfaz EVM/KPIs la implementa la 008 y la usan 005 y 010 a la vez (ADR 0001) | Una clase concreta obligaría a la 005 y la 010 a esperar a la 008 |
| Cambios en el CI y en el área `Calidad` (de la 001) dentro de la 003 | Lo pide Manuel para esta spec (D-24) | Un PR `chore/` aparte: Manuel lo quiere en este PR; los archivos son suyos |

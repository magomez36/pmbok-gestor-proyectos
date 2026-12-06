---
description: "Tareas de la spec 003: portafolio, motor de fases y contratos del dominio"
---

# Tareas: Portafolio, motor de fases y contratos del dominio

**Entrada**: documentos de diseño de `specs/003-portafolio-fases/`

**Prerrequisitos**: [plan.md](plan.md), [spec.md](spec.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/](contracts/), [quickstart.md](quickstart.md)

**Tests**: obligatorios (TDD, principio IV). En cada historia, los tests se escriben primero y **deben fallar** antes de implementar. Los tests que tocan MongoDB declaran `uses(Tests\Support\TruncaMongo::class)`; los que usan el motor o los indicadores siembran `CatalogoInicialSeeder` en `beforeEach` (research D-12).

**Organización**: por historia de usuario. La historia 7 (contratos del dominio) va primero tras la fase fundacional porque desbloquea la Ola 2 (ADR 0001) y no depende de las pantallas.

**Ejecución**: todo dentro de Docker. Ejemplo: `docker compose exec app vendor/bin/pest --filter=Portafolio`. Antes de cada commit: `docker compose exec app composer calidad`.

**Commits**: uno por tarea o grupo pequeño, con el formato `tipo(spec-003): …` (`AGENTS.md`).

**Vistas**: antes de escribir las vistas se lee `docs/sistema-de-diseno.md` y se consulta la skill `modern-web-guidance` (research D-21). Solo componentes y tokens existentes; fechas con `x-ui.fecha`.

## Formato: `[ID] [P?] [Historia] Descripción`

- **[P]**: se puede hacer en paralelo (archivos distintos, sin dependencias pendientes).
- **[US1]…[US7]**: historia de [spec.md](spec.md) a la que pertenece.

---

## Fase 1: Setup

**Propósito**: punto de partida verde y archivos vacíos del área.

- [X] T001 Punto de control: `docker compose exec app composer calidad` en verde en la rama recién creada (línea base de tests y cobertura antes de la 003)
- [X] T002 [P] Crear routes/web/portafolio.php con el comentario de cabecera de la spec y un grupo `Route::middleware('interno')` vacío (contracts/rutas-http.md)

---

## Fase 2: Fundacional (prerrequisitos que bloquean)

**Propósito**: enumeraciones del ciclo de vida, modelo `Proyecto` con la regla de acceso, catálogo de entregables sembrado en todos los entornos e índices del portafolio. **Ninguna historia empieza antes de que esta fase termine.**

### Tests fundacionales (primero; deben fallar)

- [X] T003 [P] Tests unitarios de los enums del ciclo de vida en tests/Unit/Portafolio/EnumsCicloDeVidaTest.php: `Fase` (valores de data-model.md → `proyectos.fase`, `etiqueta()`, `numero()`, `siguiente()`, `anterior()`, `enOrden()`), `EstadoProyecto` (data-model.md → `proyectos.estado`), `DominioDesempeno` (8 dominios con etiqueta, data-model.md → `definiciones_entregables.dominios`), `ModoCumplimiento` (data-model.md → `definiciones_entregables.modo`), `TipoTransicion` (data-model.md → `proyectos.transiciones[].tipo`: avance, retroceso, cierre) (FR-011, FR-012)
- [X] T004 [P] Tests del modelo en tests/Feature/Portafolio/ProyectoModelTest.php: colección `proyectos`; `codigo` normalizado a mayúsculas y sin espacios (data-model.md → `proyectos.codigo`); casts de `fase`, `estado` (enums), `fase_iniciada_en` y `cerrado_en` (fechas); `transiciones` se guarda como lista de subdocumentos con su `aprobacion` (data-model.md → `proyectos.transiciones`); `gerenteAsignadoId()` devuelve `gerente_id`; relación `gerente()` con `User` usando la cadena del `_id` (research D-07)
- [X] T005 [P] Tests del catálogo inicial en tests/Feature/Portafolio/CatalogoInicialTest.php: siembra las 22 definiciones de data-model.md (clave, fase, nombre, dominios, obligatorio, `modo = automatico`, spec y orden; data-model.md → `definiciones_entregables`), los 14 indicadores con sus umbrales (data-model.md → `indicadores_kpi`) y los 4 catálogos de valores (data-model.md → `catalogos`); es idempotente (dos ejecuciones = mismos documentos) y no pisa un cambio del Superadmin (obligatorio cambiado se conserva); `CatalogoInicialSeeder` se ejecuta en cualquier entorno (research D-12) (FR-012, FR-013)
- [X] T006 [P] Tests de índices en tests/Feature/Portafolio/IndicesPortafolioTest.php: existen los índices de data-model.md para `proyectos`, `definiciones_entregables`, `entregables_proyecto`, `catalogos`, `indicadores_kpi` y `mediciones_kpi`; los únicos rechazan duplicados (`codigo`, `clave`, `{proyecto_id, clave}`); la migración de datos deja el catálogo sembrado tras `migrate:fresh`
- [X] T007 [P] Tests de la Policy en tests/Feature/Portafolio/ProyectoPolicyTest.php: matriz completa de research D-14 (`viewAny`, `create`, `view`, `administrar`, `cambiarFase`, `gestionarEntregables`) para Superadmin, gerente asignado, gerente ajeno, usuario desactivado; 404 frente a 403 con los mensajes de contracts/rutas-http.md; el Superadmin recibe 403 de solo lectura en `cambiarFase` y `gestionarEntregables`; `administrar` deniega con 403 un proyecto cerrado (FR-007, FR-009, FR-010, FR-018, FR-020)
- [X] T008 [P] Test unitario de `App\Support\Dinero` en tests/Unit/Portafolio/DineroTest.php: `formatear(1234567)` = "$ 12.345,67", cero, negativos y redondeo (research D-08)

### Implementación fundacional

- [X] T009 [P] Crear los enums `Fase`, `EstadoProyecto`, `DominioDesempeno`, `ModoCumplimiento` y `TipoTransicion` en app/Models/Enums/ con `etiqueta()` en español (contracts/motor-fases.md)
- [X] T010 Crear app/Models/Proyecto.php (implementa `AsignadoAGerente`; campos y casts de data-model.md → `proyectos`: mutador de data-model.md → `proyectos.codigo` (mayúsculas, sin espacios), casts de data-model.md → `proyectos.fase` y `proyectos.estado` (enums), PHPDoc con la forma de data-model.md → `proyectos.transiciones` (incluida `aprobacion`); relación `gerente()` con data-model.md → `proyectos.gerente_id` como cadena) y database/factories/ProyectoFactory.php con los estados de contracts/modelos-y-datos-de-prueba.md (`paraGerente`, `enFase` con historial coherente, `enPausa`, `cerrado`)
- [X] T011 [P] Crear app/Models/DefinicionEntregable.php, app/Models/EntregableProyecto.php, app/Models/Catalogo.php e app/Models/IndicadorKpi.php con sus factories (data-model.md → `definiciones_entregables`, `entregables_proyecto`, `catalogos`, `indicadores_kpi`; casts de data-model.md → `definiciones_entregables.modo`, `definiciones_entregables.dominios` (lista de `DominioDesempeno`), `definiciones_entregables.fase`, `entregables_proyecto.completado`, `indicadores_kpi.perspectiva`, `indicadores_kpi.unidad` e `indicadores_kpi.sentido`) y los enums `PerspectivaCmi`, `UnidadIndicador` y `SentidoIndicador`
- [X] T012 Crear app/Services/Portafolio/Fases/CatalogoInicial.php (siembra idempotente de definiciones, indicadores y catálogos de data-model.md), database/seeders/Portafolio/CatalogoInicialSeeder.php y la llamada en database/seeders/DatabaseSeeder.php (research D-12)
- [X] T013 Crear database/migrations/2026_12_06_000001_crear_indices_de_portafolio.php (índices de data-model.md → `proyectos`, `definiciones_entregables`, `entregables_proyecto`, `catalogos`, `indicadores_kpi`, `mediciones_kpi`) y database/migrations/2026_12_06_000003_sembrar_catalogo_inicial.php (llama a `CatalogoInicial`)
- [X] T014 Crear app/Policies/Portafolio/ProyectoPolicy.php (extiende `PoliticaDeProyecto`, research D-14) y registrarla con `Gate::policy` en app/Providers/AppServiceProvider.php
- [X] T015 [P] Crear app/Support/Dinero.php (research D-08)
- [X] T016 Punto de control: T003-T008 en verde; `composer calidad` en verde

**Commits sugeridos**: `feat(spec-003): enums del ciclo de vida y modelo Proyecto` · `feat(spec-003): catálogo inicial de entregables, indicadores y catálogos` · `feat(spec-003): Policy de proyecto sobre la regla de acceso de la 002`

---

## Fase 3: Historia 7 - Contratos del dominio y datos de prueba (P1) 🎯 desbloquea la Ola 2

**Objetivo**: los 20 modelos de información del proyecto, sus factories e índices, la interfaz EVM/KPIs con su doble y los 5 proyectos de demostración.

**Prueba independiente**: `db:seed` en un entorno limpio crea 5 proyectos en fases, estados y salud distintos, repartidos entre los 3 gerentes, con datos coherentes según su fase; las factories crean cada entidad con referencias del mismo proyecto.

### Tests de la historia 7 (primero; deben fallar)

- [X] T017 [P] [US7] Tests de los modelos de contrato en tests/Feature/Portafolio/Contratos/ModelosContratoTest.php, un caso por modelo con dataset: colección de data-model.md, factory válida, casts de enums y fechas, importes enteros en centavos (data-model.md → convenciones), `proyecto()` devuelve su proyecto y `gerenteAsignadoId()` el gerente del proyecto (research D-15); los Gates `proyecto.ver`/`proyecto.gestionar` aplican la regla a un riesgo, una tarea y un acta (FR-028) (FR-027, FR-030: sin reglas de negocio)
- [X] T018 [P] [US7] Tests de coherencia de las factories en tests/Feature/Portafolio/Contratos/FactoriesCoherentesTest.php: referencias dentro del mismo proyecto (horas → tarea y miembro; tarea → actividad; RACI → elemento y miembro), `severidad = probabilidad × impacto` (data-model.md → `riesgos.severidad`), `costo_centavos = horas × costo_hora_centavos` (data-model.md → `registros_horas.costo_centavos`), fin ≥ inicio (data-model.md → `actividades.fin_planificado`), `lineas_base.contenido` con la forma de su `tipo` (data-model.md → `lineas_base.contenido`), y cada estado de contracts/modelos-y-datos-de-prueba.md produce lo que dice (FR-029)
- [X] T019 [P] [US7] Tests de índices de contratos en tests/Feature/Portafolio/Contratos/IndicesContratosTest.php: existen los índices de data-model.md de las 20 colecciones de contratos; los únicos 1:1 (`actas_proyecto_unique`, `planes_proyecto_unique`, `informes_cierre_unique`) y de código (`riesgos_codigo_unique`, `incidentes_codigo_unique`, `solicitudes_codigo_unique`, `lineas_base_version_unique`, `raci_unique`, `mediciones_unique`) rechazan duplicados; `lecciones_texto` es de texto en español
- [X] T020 [P] [US7] Tests del contrato de indicadores en tests/Unit/Portafolio/Contratos/ServicioIndicadoresDePruebaTest.php: el doble implementa `ServicioIndicadores`; los tres casos de `CasosConocidos` cumplen CV = EV − AC, SV = EV − PV, CPI = EV/AC, SPI = EV/PV, EAC = BAC/CPI, ETC = EAC − AC y VAC = BAC − EAC (redondeo a centavos) y la salud de contracts/indicadores.md con los umbrales de D-05; `KpisProyecto::valores()` devuelve exactamente las 14 claves del catálogo de indicadores; `fijar()` y `llamadas()` funcionan; resolver la interfaz sin binding falla (research D-16) (FR-031)
- [X] T021 [P] [US7] Tests del seeder de demostración en tests/Feature/Portafolio/Contratos/ProyectosDemostracionSeederTest.php: 5 proyectos con código, gerente, fase, estado de research D-18 (al menos uno por fase; en curso, en pausa y cerrado; los 3 gerentes); cada proyecto tiene la información de la tabla de contracts/modelos-y-datos-de-prueba.md y ninguna de fases posteriores; `PRY-002` con todos sus obligatorios completos (listo para avanzar) y `PRY-001` con el acta pendiente; historial de transiciones coherente con la fase (cada avance con su aprobación registrada); idempotente; no hace nada fuera de `local`/`testing` (FR-033)
- [X] T022 [P] [US7] Test de salud de los datos de demostración en tests/Feature/Portafolio/Contratos/SaludDemostracionTest.php: recalcula BAC, PV, EV y AC a fecha de hoy con la regla de referencia de contracts/indicadores.md a partir de los datos crudos y comprueba CPI y SPI de research D-18 (2 decimales) y la salud verde/amarillo/rojo con los umbrales del catálogo; las últimas `mediciones_kpi` coinciden (FR-034)

### Implementación de la historia 7

- [X] T023 [P] [US7] Crear el trait app/Models/Concerns/PerteneceAProyecto.php (relación `proyecto()` y `gerenteAsignadoId()` delegando en el proyecto, research D-15)
- [X] T024 [P] [US7] Crear los enums restantes en app/Models/Enums/ (`EstadoActa`, `EnfoqueDesarrollo`, `TipoElementoAlcance`, `TipoDependencia`, `RolRaci`, `EstrategiaRiesgo`, `EstadoRiesgo`, `TipoLineaBase`, `EstadoTarea`, `PrioridadIncidente`, `EstadoIncidente`, `EstadoEntregableProducto`, `EstadoSolicitudCambio`, `OrigenMedicion`) con `etiqueta()` (data-model.md)
- [X] T025 [P] [US7] Modelos y factories de Inicio: app/Models/ActaConstitucion.php e app/Models/Interesado.php (data-model.md → `actas_constitucion`, `interesados`; cast de data-model.md → `actas_constitucion.estado`; la factory respeta data-model.md → `interesados.poder` e `interesados.interes` (1-5)) con database/factories/ActaConstitucionFactory.php (`aprobada`) e InteresadoFactory.php (`patrocinador`, `cuadrante`)
- [X] T026 [P] [US7] Modelos y factories de Planificación: PlanProyecto, MiembroEquipo, ElementoAlcance, Actividad, PartidaPresupuesto, AsignacionRaci, Riesgo, Comunicacion y LineaBase en app/Models/ y database/factories/ (data-model.md → `planes_proyecto` … `lineas_base`; estados de contracts/modelos-y-datos-de-prueba.md). Casts y rangos que respetan las factories: data-model.md → `planes_proyecto.enfoque`, `miembros_equipo.dedicacion_porcentaje` (1-100), `elementos_alcance.tipo`, `elementos_alcance.nivel` (≥ 1), `actividades.porcentaje_avance` (0-100), `actividades.dependencias` (`tipo` de `TipoDependencia`), `asignaciones_raci.rol`, `riesgos.probabilidad` e `riesgos.impacto` (1-5), `riesgos.severidad` (1-25), `riesgos.estrategia`, `riesgos.estado`, `lineas_base.tipo`, `lineas_base.version` (≥ 1) y `lineas_base.vigente` (una por tipo)
- [X] T027 [P] [US7] Modelos y factories de Ejecución: Tarea, RegistroHoras, CostoReal, Incidente y EntregableProducto (data-model.md → `tareas` … `entregables_producto`; casts y rangos: data-model.md → `tareas.estado`, `tareas.porcentaje_avance` (0-100), `registros_horas.horas` (> 0), `registros_horas.costo_centavos`, `incidentes.prioridad`, `incidentes.estado` y `entregables_producto.estado`)
- [X] T028 [P] [US7] Modelos y factories de Control, Cierre y CMI: SolicitudCambio, LeccionAprendida, InformeCierre y MedicionKpi (data-model.md → `solicitudes_cambio`, `lecciones_aprendidas`, `informes_cierre`, `mediciones_kpi`; casts: data-model.md → `solicitudes_cambio.estado`, `solicitudes_cambio.lineas_afectadas`, `lecciones_aprendidas.fase`, `lecciones_aprendidas.dominios` y `mediciones_kpi.origen`)
- [X] T029 [US7] Añadir a app/Models/Proyecto.php las relaciones `hasOne`/`hasMany` con cada modelo de contrato (data-model.md → `proyectos`, "Relaciones")
- [X] T030 [US7] Crear database/migrations/2026_12_06_000002_crear_indices_de_contratos.php con los índices de data-model.md de las 20 colecciones de contratos
- [X] T031 [P] [US7] Crear la interfaz y los objetos de valor en app/Contracts/Indicadores/ (`ServicioIndicadores`, `ValorGanado`, `KpisProyecto` con `valores()`, `KpisPortafolio`) según contracts/indicadores.md
- [X] T032 [P] [US7] Crear tests/Dobles/Indicadores/CasosConocidos.php y tests/Dobles/Indicadores/ServicioIndicadoresDePrueba.php (research D-17)
- [X] T033 [US7] Crear database/seeders/Portafolio/ProyectosDemostracionSeeder.php y un constructor por proyecto (database/seeders/Portafolio/Demostracion/) con los datos fijos de research D-18 y la tabla de contracts/modelos-y-datos-de-prueba.md (estado del ciclo de vida escrito directamente: data-model.md → `proyectos.fase`, `proyectos.estado`, `proyectos.fase_iniciada_en` y `proyectos.transiciones`; importes elegidos para la regla de referencia; fechas relativas a hoy; entregables de fase y transiciones según la situación); llamarlo desde database/seeders/DatabaseSeeder.php después de `CatalogoInicialSeeder`
- [X] T034 [US7] Punto de control: T017-T022 en verde; `php artisan db:seed` dos veces en local sin duplicados; `composer calidad` en verde

**Commits sugeridos**: `feat(spec-003): modelos de contrato de Inicio y Planificación` · `feat(spec-003): modelos de contrato de Ejecución, Control y Cierre` · `feat(spec-003): índices de los contratos del dominio` · `feat(spec-003): interfaz de valor ganado y KPIs con su doble` · `feat(spec-003): proyectos de demostración coherentes`

---

## Fase 4: Historia 1 - Alta y edición de proyectos (P1)

**Objetivo**: el Superadmin crea proyectos, los edita, cambia el gerente y los pausa, con auditoría.

**Prueba independiente**: crear un proyecto, reasignarlo y pausarlo, y verlo en la bitácora.

### Tests de la historia 1 (primero; deben fallar)

- [X] T035 [P] [US1] Tests del servicio en tests/Feature/Portafolio/GestionProyectosServiceTest.php: `crear()` deja Inicio, En curso, `fase_iniciada_en` y `transiciones = []` (FR-002) y registra `portafolio.proyecto.creado` con sus cambios; `actualizar()` registra por separado `portafolio.proyecto.editado`, `gerente_cambiado` (con nombres en `datos`), `pausado` y `reanudado` (data-model.md → "Acciones que registra la 003"); no registra nada si no cambia nada; si la bitácora falla no se guarda el cambio (FR-004); un proyecto cerrado no se edita
- [X] T036 [P] [US1] Tests de validación en tests/Feature/Portafolio/ProyectoRequestsTest.php: código obligatorio, `^[A-Z0-9-]{3,20}$` tras normalizar y único sin distinguir mayúsculas (data-model.md → `proyectos.codigo`); nombre obligatorio ≤ 150 y descripción ≤ 2000 (data-model.md → `proyectos.nombre`, `proyectos.descripcion`); gerente = usuario Administrador activo (data-model.md → `proyectos.gerente_id`); estado solo `en_curso`/`en_pausa` en la edición (data-model.md → `proyectos.estado`); mensajes en español de contracts/rutas-http.md
- [X] T037 [P] [US1] Tests HTTP en tests/Feature/Portafolio/ProyectosHttpTest.php: formulario de alta (selección solo con gerentes activos), alta → `302` al detalle con aviso; edición con código solo de lectura y aviso de gerente desactivado; actualización → `302` con aviso; un gerente → 403 en crear y 403/404 en editar; el detalle muestra los datos generales y el estado (FR-001, FR-003, FR-006)

### Implementación de la historia 1

- [X] T038 [US1] Crear app/Services/Portafolio/GestionProyectosService.php (`crear`, `actualizar`; transacción + auditoría, research D-13 y data-model.md → acciones)
- [X] T039 [P] [US1] Crear app/Http/Requests/Portafolio/CrearProyectoRequest.php y ActualizarProyectoRequest.php (reglas de data-model.md → `proyectos.codigo` (`^[A-Z0-9-]{3,20}$`, único), `proyectos.nombre` (≤ 150), `proyectos.descripcion` (≤ 2000), `proyectos.gerente_id` (Administrador activo) y `proyectos.estado` (`en_curso`/`en_pausa` en la edición); mensajes en español; claves nuevas en lang/es/validation.php solo si hacen falta, sin cambiar las existentes)
- [X] T040 [US1] Crear app/Http/Controllers/Portafolio/ProyectoController.php (`create`, `store`, `show` con datos generales, `edit`, `update`; controlador delgado con `authorize`) y sus rutas en routes/web/portafolio.php
- [X] T041 [US1] Vistas resources/views/portafolio/proyectos/crear.blade.php, editar.blade.php y detalle.blade.php (datos generales) con `x-ui.encabezado-pagina`, `x-ui.migas`, `x-formulario.*` y `x-formulario.resumen-errores` (research D-21) (FR-035)
- [X] T042 [US1] Punto de control: T035-T037 en verde; `composer calidad` en verde

**Commit sugerido**: `feat(spec-003): alta, edición, cambio de gerente y pausa de proyectos`

---

## Fase 5: Historia 2 - Aislamiento por proyecto (P1)

**Objetivo**: R-8.1 sobre el modelo real: cada gerente solo ve y modifica lo suyo.

**Prueba independiente**: tests de toda la matriz y de cada ruta del área con gerentes distintos.

### Tests de la historia 2 (primero; deben fallar)

- [X] T043 [P] [US2] Test de aceptación R-8.1 en tests/Feature/Portafolio/AislamientoProyectosTest.php: con los proyectos de demostración, cada gerente solo ve los suyos en el listado (la portada se prueba en T074); para **cada ruta** de contracts/rutas-http.md que recibe `{proyecto}`, un gerente ajeno recibe 404 y queda `acceso.denegado` en la bitácora; el Superadmin recibe 403 en las de gestionar; el proyecto ajeno no cambia (FR-007 a FR-010, SC-003). Las rutas de fases y entregables se añaden a este test en sus historias.
- [X] T044 [P] [US2] Test del listado limitado en tests/Feature/Portafolio/ListadoProyectosTest.php: `GET /proyectos` como gerente devuelve solo sus proyectos e ignora el filtro `gerente`; como Superadmin, todos; usuario desactivado → sesión cerrada (FR-008)

### Implementación de la historia 2

- [X] T045 [US2] Añadir `ProyectoController@index` mínimo (tabla con código, nombre, gerente, fase y estado; `limitarConsulta` de la 002) y su ruta; vista resources/views/portafolio/proyectos/index.blade.php con `x-ui.tabla`, estado vacío y `x-ui.paginacion`
- [X] T046 [US2] Punto de control: T043-T044 en verde

**Commit sugerido**: `test(spec-003): un gerente no ve ni modifica proyectos ajenos (R-8.1)`

---

## Fase 6: Historia 3 - Paso de fase con entregables y aprobación (P1)

**Objetivo**: motor de fases completo: avance con la aprobación registrada, retroceso y cierre, que realiza el gerente asignado; API de entregables para las specs 004-009.

**Prueba independiente**: con proyectos de prueba, avanzar como gerente registrando la aprobación, retroceder y cerrar, y comprobar que con faltantes, sin los datos de la aprobación o como Superadmin no se puede.

### Tests de la historia 3 (primero; deben fallar)

- [X] T047 [P] [US3] Tests de `EntregablesDeFase` (modo automático) en tests/Feature/Portafolio/Fases/EntregablesDeFaseTest.php: `completar()` crea o actualiza el documento de data-model.md → `entregables_proyecto` (completado, fecha, actor, comentario, referencia) y registra `portafolio.entregable.completado` una sola vez (idempotente); `reabrir()` lo deja pendiente con motivo y registra `reabierto`; clave inexistente, clave manual o proyecto cerrado → `LogicException`; no abre transacción (participa en la de quien llama: un fallo posterior en la transacción deshace el entregable) (FR-015, contracts/motor-fases.md)
- [X] T048 [P] [US3] Tests de `MotorFases::estado()` en tests/Feature/Portafolio/Fases/EstadoFaseTest.php: entregables activos de la fase actual en orden, faltantes = obligatorios activos pendientes, inactivos y opcionales no bloquean, fase sin obligatorios → `puedeAvanzar`; `puedeRetroceder` falso en Inicio, en pausa y cerrado; `resumen` con los textos de contracts/motor-fases.md para cada situación (faltan, lista para pasar, lista para cerrar, pausa, cerrado)
- [X] T049 [P] [US3] Tests de las operaciones en tests/Feature/Portafolio/Fases/MotorFasesTest.php: `avanzar` (solo en curso y sin faltantes; pasa exactamente a la fase siguiente; actualiza `fase_iniciada_en`; añade la transición `avance` con data-model.md → `proyectos.transiciones[].aprobacion` (fecha, nombre, rol), comentario, `registrada_por`/`registrada_en` y `entregables_completos`; registra `portafolio.fase.avanzada`; en Cierre deja `cerrado` y `cerrado_en`, transición `cierre` y registra `portafolio.proyecto.cerrado`); `retroceder` (una fase atrás, transición `retroceso` con motivo y sin aprobación, no en Inicio, no en pausa ni cerrado; registra `portafolio.fase.retrocedida`); con faltantes el error nombra los entregables; nunca se salta una fase; si la bitácora falla, la fase no cambia (FR-016, FR-017, FR-019 a FR-021)
- [X] T050 [P] [US3] Test de concurrencia en tests/Feature/Portafolio/Fases/CambioDeFaseConcurrenteTest.php: con dos copias del mismo proyecto en memoria (dos pestañas), avanzar con la primera y después con la segunda (misma fase esperada) → la segunda recibe "La fase del proyecto cambió mientras tanto…", el proyecto avanzó una sola fase y el historial tiene una sola transición nueva; lo mismo con avanzar y retroceder (FR-022, research D-10)
- [X] T051 [P] [US3] Tests HTTP en tests/Feature/Portafolio/FasesHttpTest.php: rutas de contracts/rutas-http.md → "Paso de fase" con sus avisos y errores en `fase`; validación de data-model.md → `proyectos.transiciones[].aprobacion` (`fecha_aprobacion` obligatoria y no posterior a hoy, interpretada en `Fechas::zona()`; `aprobado_por` y `rol_aprobador` obligatorios ≤ 150) y de data-model.md → `proyectos.transiciones[].comentario` (obligatorio ≤ 1000), conservando lo escrito; gerente asignado: avanzar y retroceder sí; Superadmin: 403 de solo lectura en las cuatro rutas; formulario del paso con los obligatorios completos y la confirmación del cierre; formulario con faltantes → redirige con el error; página de confirmación del retroceso con motivo obligatorio y el foco en "Cancelar"; ampliar tests/Feature/Portafolio/AislamientoProyectosTest.php con estas rutas (404 para el gerente ajeno) (FR-016 a FR-019, SC-002)

### Implementación de la historia 3

- [X] T052 [P] [US3] Crear app/Services/Portafolio/Fases/ReferenciaEntregable.php, AprobacionFase.php, EntregableEnFase.php y EstadoFase.php (objetos de valor de contracts/motor-fases.md)
- [X] T053 [US3] Crear app/Services/Portafolio/Fases/EntregablesDeFase.php (`completar`, `reabrir` sin transacción; actor de la sesión o "Sistema"; auditoría; research D-04, D-11, D-13)
- [X] T054 [US3] Crear app/Services/Portafolio/Fases/MotorFases.php (`estado`, `avanzar`, `retroceder`; transacción con 3 intentos; actualización condicional sobre la fase esperada y `en_curso`; auditoría; research D-10, D-13)
- [X] T055 [P] [US3] Crear app/Http/Requests/Portafolio/AvanzarFaseRequest.php (data-model.md → `proyectos.transiciones[].aprobacion`: `fecha_aprobacion` fecha ≤ hoy en `Fechas::zona()`, `aprobado_por` y `rol_aprobador` ≤ 150; data-model.md → `proyectos.transiciones[].comentario` ≤ 1000; `fase` oculto, valor de `Fase`) y RetrocederFaseRequest.php (`motivo` obligatorio ≤ 1000; `fase` oculto)
- [X] T056 [US3] Crear app/Http/Controllers/Portafolio/FaseController.php (`formularioAvance`, `avanzar`, `confirmarRetroceso`, `retroceder`; `authorize('cambiarFase')`) y sus rutas en routes/web/portafolio.php
- [X] T057 [US3] Acciones de fase en resources/views/portafolio/proyectos/detalle.blade.php según la tabla "Acciones en la pantalla" de contracts/motor-fases.md (`@can('cambiarFase')` + `EstadoFase`), la página resources/views/portafolio/proyectos/avanzar.blade.php (formulario de la aprobación; en Cierre, con `x-ui.confirmacion`) y resources/views/portafolio/proyectos/retroceder.blade.php con `x-ui.confirmacion`
- [X] T058 [US3] Punto de control: T047-T051 en verde; `composer calidad` en verde

**Commits sugeridos**: `feat(spec-003): entregables de fase para las specs 004-009` · `feat(spec-003): motor de fases con avance, retroceso y cierre registrados por el gerente` · `feat(spec-003): pantallas del paso de fase`

---

## Fase 7: Historia 4 - Fase actual y qué falta (P1)

**Objetivo**: indicador de progreso del ciclo de vida en toda pantalla de un proyecto, entregables de la fase y el historial.

**Prueba independiente**: abrir proyectos de demostración en cada fase y comprobar el indicador, los entregables y el historial.

### Tests de la historia 4 (primero; deben fallar)

- [X] T059 [P] [US4] Tests del indicador en tests/Feature/Portafolio/ProgresoCicloTest.php: `pasosDelIndicador()` para cada fase y para un proyecto cerrado (estados y detalle de la actual; research D-20); el detalle, la edición, el formulario del paso y la confirmación del retroceso pintan `x-ui.progreso-fases` en `progreso-ciclo` con `aria-current="step"` en la fase actual y el resumen de qué falta (FR-023)
- [X] T060 [P] [US4] Tests del detalle en tests/Feature/Portafolio/DetalleProyectoTest.php: lista los entregables activos de la fase actual con nombre, dominios (etiquetas), obligatorio u opcional y estado (fecha con `x-ui.fecha` y responsable); el historial lista todas las transiciones de la más reciente a la más antigua con tipo, fases, aprobación registrada (fecha, nombre y rol; vacía en un retroceso), quién lo registró, cuándo y comentario o motivo (FR-021, FR-024)

### Implementación de la historia 4

- [X] T061 [US4] Añadir `MotorFases::pasosDelIndicador()` y crear resources/views/portafolio/partes/progreso-ciclo.blade.php (`@inject` + `x-ui.progreso-fases`, research D-20); incluirla en `@section('progreso-ciclo')` de detalle, editar, avanzar y retroceder
- [X] T062 [US4] Completar resources/views/portafolio/proyectos/detalle.blade.php: tarjeta "Fase actual" con los entregables (`x-ui.tabla`, `x-ui.insignia`) y sección "Historial de fases" (`x-ui.tabla` con estado vacío)
- [X] T063 [US4] Punto de control: T059-T060 en verde

**Commit sugerido**: `feat(spec-003): indicador de progreso del ciclo de vida, entregables e historial en el detalle`

---

## Fase 8: Historia 5 - Configurar los entregables de cada fase (P2)

**Objetivo**: el Superadmin configura el catálogo; el gerente completa y reabre los entregables manuales.

**Prueba independiente**: crear un entregable manual obligatorio, marcar otro como opcional y ver el efecto en un proyecto.

### Tests de la historia 5 (primero; deben fallar)

- [X] T064 [P] [US5] Tests del servicio en tests/Feature/Portafolio/CatalogoEntregablesServiceTest.php: crear (modo manual, activo, clave `personalizado.<ulid>`, al menos un dominio; data-model.md → `definiciones_entregables.clave`, `.dominios`, `.modo`) y editar (nombre, descripción, dominios, obligatorio, activo y orden; fase y modo no cambian) con auditoría `portafolio.definicion_entregable.creada`/`editada`; el cambio de obligatoriedad se refleja al momento en `MotorFases::estado()` de un proyecto en esa fase (FR-014, research D-12)
- [X] T065 [P] [US5] Tests de `completarManual()`/`reabrirManual()` en tests/Feature/Portafolio/Fases/EntregablesManualesTest.php: solo entregables manuales y activos (automático → error "Este entregable se completa automáticamente…"), comentario o motivo obligatorio, transacción propia con auditoría (FR-015)
- [X] T066 [P] [US5] Tests HTTP en tests/Feature/Portafolio/EntregablesHttpTest.php: configuración (índice por fase, crear, editar; sin ruta de borrado) solo para el Superadmin (gerente → 403, `DefinicionEntregablePolicy`); completar y reabrir manuales como gerente asignado (Superadmin → 403; gerente ajeno → 404, añadir al test de aislamiento); el detalle muestra los botones solo en los manuales (FR-014, FR-015)

### Implementación de la historia 5

- [X] T067 [US5] Crear app/Services/Portafolio/CatalogoEntregablesService.php (genera data-model.md → `definiciones_entregables.clave` como `personalizado.<ulid>` y fija data-model.md → `definiciones_entregables.modo` = `manual`) y añadir `completarManual`/`reabrirManual` a app/Services/Portafolio/Fases/EntregablesDeFase.php
- [X] T068 [P] [US5] Crear app/Policies/Portafolio/DefinicionEntregablePolicy.php (registro en AppServiceProvider), app/Http/Requests/Portafolio/GuardarDefinicionEntregableRequest.php (data-model.md → `definiciones_entregables.nombre` ≤ 150, `definiciones_entregables.descripcion` ≤ 1000, `definiciones_entregables.dominios` al menos uno, `definiciones_entregables.fase` solo al crear, `definiciones_entregables.orden` entero ≥ 0) y ComentarioEntregableRequest.php (comentario obligatorio ≤ 1000)
- [X] T069 [US5] Crear app/Http/Controllers/Portafolio/DefinicionEntregableController.php y EntregableProyectoController.php con sus rutas
- [X] T070 [US5] Vistas resources/views/portafolio/entregables/{index,crear,editar}.blade.php (dominios con `x-formulario.opciones` de casillas) y botones de los manuales en el detalle
- [X] T071 [US5] Punto de control: T064-T066 en verde

**Commit sugerido**: `feat(spec-003): configuración de entregables por fase y entregables manuales`

---

## Fase 9: Historia 6 - Portafolio con filtros y portada (P2)

**Objetivo**: listado completo con filtros combinables y la portada con datos reales.

**Prueba independiente**: aplicar cada filtro y sus combinaciones con los datos de demostración; abrir la portada con cada rol.

### Tests de la historia 6 (primero; deben fallar)

- [X] T072 [P] [US6] Tests del listado en tests/Feature/Portafolio/ListadoProyectosTest.php (ampliar): filtros por fase, gerente, estado y texto (código o nombre, literal) combinables y conservados al paginar; validación de valores; columnas "días en la fase" y "Entregables obligatorios: N de M" con dos consultas para la página (research D-27); estados vacíos (sin proyectos con "Nuevo proyecto" para el Superadmin; sin resultados con "Quitar filtros") (FR-005)
- [X] T073 [P] [US6] Test de índices del listado en tests/Feature/Portafolio/RendimientoPortafolioTest.php: con 1 000 proyectos, `explain` de cada filtro del listado muestra `IXSCAN` (research D-23, SC-004)
- [X] T074 [P] [US6] Tests de la portada en tests/Feature/Acceso/InicioTest.php (ampliar) y tests/Feature/Portafolio/ResumenPortafolioTest.php: Superadmin ve proyectos por fase y los 5 cambios de fase más recientes con enlace (data-model.md → `proyectos.fase_iniciada_en`, índice `proyectos_recientes`), y el cuadro de mando sigue como estado vacío; gerente ve solo sus proyectos (no los de otros gerentes) con fase y qué falta, o el estado vacío; el menú tiene "Portafolio"/"Mis proyectos" y "Entregables por fase" según el rol (FR-025, FR-026)

### Implementación de la historia 6

- [X] T075 [US6] Añadir `listar()` con filtros a app/Services/Portafolio/GestionProyectosService.php y crear app/Http/Requests/Portafolio/FiltrarProyectosRequest.php; completar `ProyectoController@index` y la vista index con `x-ui.barra-filtros`
- [X] T076 [US6] Crear app/Services/Portafolio/ResumenPortafolio.php y usarlo en app/Http/Controllers/Acceso/InicioController.php; actualizar resources/views/acceso/panel/superadmin.blade.php y gerente.blade.php (research D-19)
- [X] T077 [US6] Añadir al menú de resources/views/layouts/app.blade.php "Portafolio"/"Mis proyectos" y "Entregables por fase" (research D-19)
- [X] T078 [US6] Punto de control: T072-T074 en verde

**Commit sugerido**: `feat(spec-003): portafolio con filtros y portada con datos reales`

---

## Fase 10: CI — 0 issues nuevos de SonarQube (transversal)

**Propósito**: el pipeline falla con cualquier issue nuevo y lo muestra en el comentario (research D-24).

- [X] T079 [P] Fixtures tests/Fixtures/Calidad/sonar-issues-ninguno.json, sonar-issues-varios.json y sonar-sin-issues-disponibles.json (resumen con `project_status`, `measures` e `issues` de `api/issues/search`)
- [X] T080 [P] Tests en tests/Unit/Calidad/LectorSonarTest.php (ampliar): lee `issuesNuevos` (total) y la lista (severidad, mensaje, archivo y línea) o `null` si no hay datos
- [X] T081 [P] Tests en tests/Unit/Calidad/ResumenPrTest.php (ampliar): fila "Issues nuevos de SonarQube" con ✅ 0 / ❌ N / ⚪ no disponible y desplegable con la lista y el enlace a los issues del PR
- [X] T082 [P] Tests en tests/Feature/Calidad/VerificarIssuesSonarCommandTest.php: `calidad:verificar-issues-sonar` termina con 0 si hay 0, con 1 si hay alguno y con 1 si no hay dato (falla cerrado); mensaje en español; y en tests/Feature/Calidad/ResumenPrCommandTest.php la opción `--paso-issues`
- [X] T083 Ampliar app/Services/Calidad/LectorSonar.php, ResultadoPipeline.php y ResumenPr.php; crear app/Console/Commands/Calidad/VerificarIssuesSonarCommand.php; añadir `--paso-issues` a app/Console/Commands/Calidad/ResumenPrCommand.php
- [X] T084 Actualizar .github/workflows/ci.yml: consulta de `api/issues/search` en el paso de lectura de SonarQube, paso "Issues nuevos de SonarQube" (solo PR), `--paso-issues` en el resumen y en "Resultado final"
- [X] T085 Añadir "0 issues nuevos de SonarQube" a la Definición de Terminado de CONTRIBUTING.md, AGENTS.md y plan.md §1
- [X] T086 Punto de control: T079-T082 en verde; `composer calidad` en verde

**Commits sugeridos**: `feat(spec-003): el CI falla con issues nuevos de SonarQube` · `docs(spec-003): 0 issues nuevos de SonarQube en la Definición de Terminado`

---

## Fase 11: Pulido y aspectos transversales

- [X] T087 [P] Escribir docs/contratos.md (research D-25): modelos, factories y seeders; servicios disponibles (auditoría, fechas, dinero, acceso por proyecto, motor de fases y entregables, indicador de progreso); interfaz de indicadores y su doble; cómo registrar y completar entregables; regla de los PR de contrato; enlaces a contracts/ y data-model.md (FR-032 junto con data-model.md)
- [X] T088 [P] Completar la tabla "Propiedad de archivos" de AGENTS.md con las carpetas concretas de las specs 004-012 y añadir a la fila de la 003 `app/Models/Enums/`, `app/Models/Concerns/`, `app/Contracts/`, `app/Support/Dinero.php`, `database/seeders/Portafolio/` y `tests/Dobles/`
- [X] T089 [P] Actualizar CLAUDE.md (estado del proyecto), README.md (proyectos de demostración y cómo cargarlos) y docs/trazabilidad.md (filas de la 003: R-2.1, R-2.3, R-2.5, R-2.6, R-2.7, R-3.1, R-3.2, R-5.4, R-6.1, R-6.3, R-8.1, R-8.2, R-9.2) con su evidencia
- [X] T090 Revisar accesibilidad de las pantallas nuevas: axe DevTools y recorrido con teclado en 1440 y 768 px, modo claro y oscuro y movimiento reducido (guía del sistema de diseño); anotar el resultado en el PR (FR-035). Hecho con Playwright 1.65.1 y axe-core 4.14.1: 33 pantallas y estados × 8 combinaciones, sin problemas; detalle en el PR #8
- [X] T091 Ejecutar la validación de quickstart.md completa en Docker y anotar la evidencia (pasos y resultado) para el PR
- [X] T092 Cobertura ≥ 80 % en `app/Services/Portafolio` y `app/Policies/Portafolio` (informe de `composer test`); `composer calidad` y `calidad:verificar-marcas --base=origin/main` en verde

---

## Dependencias y orden de ejecución

### Entre fases

- **Setup (fase 1)**: sin dependencias.
- **Fundacional (fase 2)**: depende de la fase 1. Bloquea todas las historias.
- **US7 (fase 3)**: depende de la fase 2. Independiente de las pantallas.
- **US1 (fase 4)**: depende de la fase 2.
- **US2 (fase 5)**: depende de US1 (rutas de proyecto) y usa los datos de demostración de US7.
- **US3 (fase 6)**: depende de la fase 2 y de US1 (detalle).
- **US4 (fase 7)**: depende de US3 (`MotorFases::estado`).
- **US5 (fase 8)**: depende de US3 (`EntregablesDeFase`).
- **US6 (fase 9)**: depende de US2 (listado mínimo) y de US3 (qué falta en la portada).
- **CI (fase 10)**: sin dependencias de las historias; puede hacerse en cualquier momento tras la fase 1.
- **Pulido (fase 11)**: depende de todo lo anterior.

### Dentro de cada historia

Tests → (fallan) → enums y modelos → objetos de valor → servicios → Form Requests y Policies → controladores → vistas → rutas → (pasan).

### Oportunidades de paralelismo

- Fase 2: T003-T008 a la vez; después T009, T011 y T015.
- Fase 3: T017-T022 a la vez; después T023-T028 y T031-T032 a la vez.
- Fase 10 en paralelo con cualquier historia.

### Ejemplo en paralelo: historia 7

```text
T017 · T018 · T019 · T020 · T021 · T022 (tests)
→ T023 trait · T024 enums · T031 interfaz · T032 doble
→ T025 · T026 · T027 · T028 (modelos y factories por fase)
→ T029 relaciones · T030 índices → T033 seeder de demostración
```

### Ejemplo en paralelo: historia 3

```text
T047 · T048 · T049 · T050 · T051 (tests)
→ T052 objetos de valor · T055 Form Requests
→ T053 EntregablesDeFase → T054 MotorFases → T056 controlador → T057 vistas
```

## Estrategia de implementación

### MVP (historias P1)

Fase 1 → fase 2 → US7 (contratos: desbloquea a Valentina y Davide) → US1 → US2 → US3 → US4. Con eso se cumplen R-8.1 y R-8.2 y la Ola 2 puede empezar `/speckit-plan`.

### Entrega incremental

Después US5 (configuración) y US6 (filtros y portada), la fase 10 (CI) y el pulido. Cada fase termina en verde y con su commit.

---

## Phase 12: Convergence

- [X] T093 Registrar en research D-28 que las páginas del paso de fase están en resources/views/portafolio/fases/ (avanzar, confirmar-cierre, retroceder, confirmar-retroceso) y no en resources/views/portafolio/proyectos/{avanzar,retroceder}.blade.php per plan: estructura de vistas, T057 (partial)

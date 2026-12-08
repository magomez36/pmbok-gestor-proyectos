# Matriz de trazabilidad

Relaciona cada requisito de [`prompt.md`](../prompt.md) (§2 a §9) con la spec que lo cumple (tabla de [`plan.md`](../plan.md) §3.4), su estado y la evidencia.

**Reglas** (spec 001, `data-model.md` → `RequisitoTrazable`):

- **Cada PR actualiza esta matriz**, pero solo las filas de su spec ([`CONTRIBUTING.md`](../CONTRIBUTING.md)).
- Estados: `pendiente` → `en curso` (al abrir la rama de la spec) → `cumplido` (en el PR que lo integra).
- `cumplido` exige **evidencia**: un enlace a un test, a un PR o a un documento. Sin evidencia, el requisito sigue `en curso`.
- Si un requisito se reparte entre varias specs, no está `cumplido` hasta que todas lo cumplen.
- Los identificadores `R-<sección>.<n>` no se reutilizan ni se renumeran.

## §2. Roles y permisos

| ID | Requisito | Spec | Estado | Evidencia |
|---|---|---|---|---|
| R-2.1 | El Superadmin crea proyectos y les asigna un gerente | 003 | cumplido | 003: alta con código único y gerente activo, edición y cambio de gerente solo por el Superadmin, con auditoría ([`GestionProyectosServiceTest`](../tests/Feature/Portafolio/GestionProyectosServiceTest.php), [`ProyectosHttpTest`](../tests/Feature/Portafolio/ProyectosHttpTest.php), [`ProyectoRequestsTest`](../tests/Feature/Portafolio/ProyectoRequestsTest.php)) |
| R-2.2 | El Superadmin gestiona usuarios y roles | 002 | cumplido | 002: alta, edición, cambio de rol, desactivación y reactivación solo por el Superadmin, con auditoría ([`GestionUsuariosServiceTest`](../tests/Feature/Acceso/GestionUsuariosServiceTest.php), [`UsuariosHttpTest`](../tests/Feature/Acceso/UsuariosHttpTest.php), [`UsuarioPolicyTest`](../tests/Feature/Acceso/UsuarioPolicyTest.php)) |
| R-2.3 | El Superadmin ve todos los proyectos en modo lectura | 003 | cumplido | 003: el Superadmin ve todos los proyectos y su detalle, y recibe 403 "solo lectura" en el paso de fase y los entregables ([`ListadoProyectosTest`](../tests/Feature/Portafolio/ListadoProyectosTest.php), [`AislamientoProyectosTest`](../tests/Feature/Portafolio/AislamientoProyectosTest.php), [`FasesHttpTest`](../tests/Feature/Portafolio/FasesHttpTest.php)) |
| R-2.4 | El Superadmin ve el CMI consolidado del portafolio | 005, 010 | cumplido | 005: cuadro del portafolio con salud, reparto por fase y por gerente, alertas y acceso a cada proyecto ([`CuadroGeneralHttpTest`](../tests/Feature/Cmi/CuadroGeneralHttpTest.php), [`ResumenCmiTest`](../tests/Feature/Cmi/ResumenCmiTest.php)). 010: ranking de salud y presupuesto ([`RankingTest`](../tests/Feature/Cmi/RankingTest.php)) |
| R-2.5 | El Superadmin define plantillas, umbrales de KPI y catálogos | 003, 010 | cumplido | 003: configuración de entregables por fase por el Superadmin ([`CatalogoEntregablesServiceTest`](../tests/Feature/Portafolio/CatalogoEntregablesServiceTest.php), [`EntregablesHttpTest`](../tests/Feature/Portafolio/EntregablesHttpTest.php)) y estructura y valores iniciales de catálogos e indicadores ([`CatalogoInicialTest`](../tests/Feature/Portafolio/CatalogoInicialTest.php)). 010: pantallas de metas y umbrales ([`IndicadoresTest`](../tests/Feature/Cmi/IndicadoresTest.php)) y de catálogos de valores ([`CatalogosTest`](../tests/Feature/Cmi/CatalogosTest.php)) |
| R-2.6 | El Administrador gestiona de forma completa solo sus proyectos asignados y ve su CMI | 002, 003, 005 | cumplido | 002: regla de acceso por proyecto ([`AccesoProyectosTest`](../tests/Feature/Acceso/Proyectos/AccesoProyectosTest.php)). 003: el gerente gestiona sus proyectos (paso de fase, retroceso, cierre y entregables manuales) y solo ve los suyos ([`AislamientoProyectosTest`](../tests/Feature/Portafolio/AislamientoProyectosTest.php), [`FasesHttpTest`](../tests/Feature/Portafolio/FasesHttpTest.php)). 005: el gerente ve el cuadro de mando de sus proyectos y recibe 404 en los ajenos ([`AislamientoCmiTest`](../tests/Feature/Cmi/AislamientoCmiTest.php)) |
| R-2.7 | Aislamiento: cada consulta y acción se autoriza por proyecto (Policies/Gates) con tests | 002 | cumplido | 002: `AccesoProyectos`, `PoliticaDeProyecto`, Gates `proyecto.*` y filtro de listados ([`AccesoProyectosTest`](../tests/Feature/Acceso/Proyectos/AccesoProyectosTest.php), [`LimitarConsultaTest`](../tests/Feature/Acceso/Proyectos/LimitarConsultaTest.php), [`PoliticaDeProyectoTest`](../tests/Feature/Acceso/Proyectos/PoliticaDeProyectoTest.php)). 003: aplicada al modelo `Proyecto` real en todas las rutas con `{proyecto}` ([`AislamientoProyectosTest`](../tests/Feature/Portafolio/AislamientoProyectosTest.php), [`ProyectoPolicyTest`](../tests/Feature/Portafolio/ProyectoPolicyTest.php)) y a los modelos de contrato con `PerteneceAProyecto` ([`RelacionesContratoTest`](../tests/Feature/Portafolio/Contratos/RelacionesContratoTest.php)) |
| R-2.8 | Bitácora de auditoría (quién, qué, cuándo, valor anterior y nuevo) | 002 | cumplido | 002: servicio reutilizable `Auditoria`, inmutable y transaccional, consultable y filtrable por el Superadmin ([`AuditoriaTest`](../tests/Feature/Acceso/Auditoria/AuditoriaTest.php), [`CatalogoAccionesTest`](../tests/Feature/Acceso/Auditoria/CatalogoAccionesTest.php), [`AuditoriaHttpTest`](../tests/Feature/Acceso/AuditoriaHttpTest.php), [`RendimientoAuditoriaTest`](../tests/Feature/Acceso/Auditoria/RendimientoAuditoriaTest.php)) |

## §3. Flujo del proyecto

| ID | Requisito | Spec | Estado | Evidencia |
|---|---|---|---|---|
| R-3.1 | Fases en orden; no se avanza sin entregables obligatorios y aprobación registrada (fecha, responsable, comentario) | 003 | cumplido | 003: `MotorFases` avanza en orden solo con los obligatorios completos y la aprobación (fecha, nombre, rol y comentario), con protección contra cambios simultáneos ([`MotorFasesTest`](../tests/Feature/Portafolio/Fases/MotorFasesTest.php), [`CambioDeFaseConcurrenteTest`](../tests/Feature/Portafolio/Fases/CambioDeFaseConcurrenteTest.php), [`FasesHttpTest`](../tests/Feature/Portafolio/FasesHttpTest.php), [`DetalleProyectoTest`](../tests/Feature/Portafolio/DetalleProyectoTest.php)) |
| R-3.2 | Cada entregable indica su dominio de desempeño del PMBOK 7 | 003 | cumplido | 003: cada entregable tiene al menos un dominio de desempeño del PMBOK 7 y se muestra en el detalle y en la configuración ([`CatalogoInicialTest`](../tests/Feature/Portafolio/CatalogoInicialTest.php), [`CatalogoEntregablesServiceTest`](../tests/Feature/Portafolio/CatalogoEntregablesServiceTest.php), [`DetalleProyectoTest`](../tests/Feature/Portafolio/DetalleProyectoTest.php)) |
| R-3.3 | Inicio: acta de constitución, registro de interesados (poder/interés), aprobación del sponsor | 004 | cumplido | 004: acta con objetivo, justificación, alcance de alto nivel, presupuesto en centavos, fechas preliminares, sponsor, supuestos y restricciones ([`ActaConstitucionServiceTest`](../tests/Feature/Inicio/ActaConstitucionServiceTest.php), [`GuardarActaRequestTest`](../tests/Feature/Inicio/GuardarActaRequestTest.php), [`ActaHttpTest`](../tests/Feature/Inicio/ActaHttpTest.php)); aprobación del sponsor con fecha, nombre, rol y comentario, y su retirada ([`AprobacionActaServiceTest`](../tests/Feature/Inicio/AprobacionActaServiceTest.php), [`AprobarActaRequestTest`](../tests/Feature/Inicio/AprobarActaRequestTest.php), [`AprobacionActaHttpTest`](../tests/Feature/Inicio/AprobacionActaHttpTest.php)); registro de interesados con poder e interés y matriz accesible ([`InteresadosServiceTest`](../tests/Feature/Inicio/InteresadosServiceTest.php), [`InteresadosHttpTest`](../tests/Feature/Inicio/InteresadosHttpTest.php), [`MatrizHttpTest`](../tests/Feature/Inicio/MatrizHttpTest.php)); Inicio completa con el acta aprobada y al menos un interesado ([`FaseInicioCompletaTest`](../tests/Feature/Inicio/FaseInicioCompletaTest.php)); aislamiento de las 17 rutas ([`AislamientoInicioTest`](../tests/Feature/Inicio/AislamientoInicioTest.php)); acceso al acta y a los interesados desde el detalle del proyecto con el punto de extensión de la 003 ([`EnlacesDetalleProyectoTest`](../tests/Feature/Inicio/EnlacesDetalleProyectoTest.php)) |
| R-3.4 | Planificación: enfoque, alcance y EDT/backlog, cronograma Gantt, presupuesto y línea base, RACI, riesgos, comunicaciones, calidad y aceptación | 006 | pendiente | |
| R-3.5 | Ejecución: tareas en Kanban, horas y costos reales, incidentes, entregables con aceptación del cliente | 007 | pendiente | |
| R-3.6 | Seguimiento y control: valor ganado, semáforos, solicitudes de cambio que actualizan la línea base, riesgos y lecciones en curso | 008 | cumplido | 008: valor ganado con fecha de corte, semáforos y mediciones guardadas ([`CalculoValorGanadoTest`](../tests/Unit/Control/CalculoValorGanadoTest.php), [`SemaforoIndicadorTest`](../tests/Unit/Control/SemaforoIndicadorTest.php), [`ValorGanadoTest`](../tests/Feature/Control/ValorGanadoTest.php)), solicitudes de cambio que crean versiones de las líneas base ([`CambiosServiceTest`](../tests/Feature/Control/CambiosServiceTest.php), [`CambiosHttpTest`](../tests/Feature/Control/CambiosHttpTest.php), [`LineasBaseTest`](../tests/Feature/Control/LineasBaseTest.php)), riesgos y lecciones ([`RiesgosTest`](../tests/Feature/Control/RiesgosTest.php), [`LeccionesTest`](../tests/Feature/Control/LeccionesTest.php)) |
| R-3.7 | Cierre: aceptación formal, informe final frente a la línea base, lecciones aprendidas, archivo en solo lectura | 009 | pendiente | |

## §4. Cuadros de mando integrales

| ID | Requisito | Spec | Estado | Evidencia |
|---|---|---|---|---|
| R-4.1 | Cuatro perspectivas del Balanced Scorecard con KPIs, metas, umbrales configurables y semáforo | 010 | cumplido | 010: [`PerspectivasProyectoTest`](../tests/Feature/Cmi/PerspectivasProyectoTest.php), [`IndicadoresTest`](../tests/Feature/Cmi/IndicadoresTest.php) |
| R-4.2 | CMI por proyecto: KPIs, tendencia, alertas y fase actual | 005, 010 | cumplido | 005: fase actual, días, entregables, CPI y SPI con semáforo y alertas ([`CuadroProyectoHttpTest`](../tests/Feature/Cmi/CuadroProyectoHttpTest.php), [`CuadroDeMandoTest`](../tests/Feature/Cmi/CuadroDeMandoTest.php)). 010: los 14 KPIs y su tendencia ([`PerspectivasProyectoTest`](../tests/Feature/Cmi/PerspectivasProyectoTest.php), [`SatisfaccionTest`](../tests/Feature/Cmi/SatisfaccionTest.php)) |
| R-4.3 | CMI de portafolio: ranking por salud, distribución por fase, presupuesto total frente a ejecutado, proyectos en rojo y detalle | 005, 010 | cumplido | 005: distribución por fase, proyectos en rojo y con alertas, y detalle ([`CuadroGeneralHttpTest`](../tests/Feature/Cmi/CuadroGeneralHttpTest.php)). 010: ranking y presupuesto total frente al ejecutado ([`RankingTest`](../tests/Feature/Cmi/RankingTest.php)) |
| R-4.4 | Exportación a PDF y Excel | 010 | cumplido | 010: [`ExportacionTest`](../tests/Feature/Cmi/ExportacionTest.php) |

## §5. Usabilidad, UX y UI

| ID | Requisito | Spec | Estado | Evidencia |
|---|---|---|---|---|
| R-5.1 | 10 heurísticas de Nielsen y WCAG 2.2 AA (contraste, teclado, etiquetas, foco visible) | todas, 012 | en curso | Sistema de diseño: paleta con contraste AA comprobado, foco visible global, etiquetas y errores en línea en los componentes ([`ComponentesTest`](../tests/Feature/Diseno/ComponentesTest.php)); modo oscuro con contraste AA en los dos modos comprobado por [`ModoOscuroTest`](../tests/Feature/Diseno/ModoOscuroTest.php), también en los 101 puntos de cada degradado; movimiento de 300 ms como mucho que respeta `prefers-reduced-motion` y botón cargando con `aria-busy` ([`MovimientoTest`](../tests/Feature/Diseno/MovimientoTest.php)); pantallas de la 001 y la 002 sin problemas de axe ni de teclado en 1440 y 768 px, en modo claro y oscuro y con movimiento reducido (PR del sistema de diseño). 003: sus 33 pantallas y estados (portafolio, alta y edición, detalle, paso, retroceso y cierre de fase, entregables manuales, configuración de entregables y portadas) sin problemas de axe ni de teclado en las mismas condiciones (PR #8). Cada spec lo mantiene en sus pantallas |
| R-5.2 | Diseño responsive (escritorio y tableta como mínimo) | todas, 012 | en curso | Sistema de diseño: layout, filtros, tablas y menú adaptables, sin desbordamiento horizontal en 1440 y 768 px en las pantallas de la 001 y la 002 (PR del sistema de diseño) y de la 003 (PR #8) |
| R-5.3 | Interfaz completamente en español | todas, 012 | en curso | Sistema de diseño: todos los componentes y textos para lectores de pantalla en español ([`docs/sistema-de-diseno.md`](sistema-de-diseno.md)) |
| R-5.4 | Navegación guiada por fases con indicador de progreso | 003 | cumplido | Sistema de diseño: `x-ui.progreso-fases` ([`ComponentesTest`](../tests/Feature/Diseno/ComponentesTest.php)). 003: conectado a las fases reales con qué falta para avanzar en todas las pantallas del proyecto ([`ProgresoCicloTest`](../tests/Feature/Portafolio/ProgresoCicloTest.php)) |
| R-5.5 | Validaciones en línea, errores claros y confirmación de acciones destructivas | todas, 012 | en curso | Sistema de diseño: errores en línea y resumen de errores en los campos, `x-ui.confirmacion` en página o diálogo ([`ComponentesTest`](../tests/Feature/Diseno/ComponentesTest.php), [`CatalogoTest`](../tests/Feature/Diseno/CatalogoTest.php)) |
| R-5.6 | Sistema de diseño consistente y estados vacíos que expliquen qué hacer | 001, 012 | en curso | Tokens, componentes y [`docs/sistema-de-diseno.md`](sistema-de-diseno.md), con `x-ui.estado-vacio` (la pantalla de inicio deja preparados el portafolio y el cuadro de mando con su estado vacío: [`InicioTest`](../tests/Feature/Acceso/InicioTest.php)); el CI rechaza los colores escritos a mano en las vistas ([`VerificarEstilosCommandTest`](../tests/Feature/Calidad/VerificarEstilosCommandTest.php)). La 012 lo completa |

## §6. Tecnología

| ID | Requisito | Spec | Estado | Evidencia |
|---|---|---|---|---|
| R-6.1 | Laravel (última estable) con MVC: Policies, Form Requests y Services | 001, 002, 003 | cumplido | 001: Laravel 13 con controladores delgados y Services ([`app/Services/Estado/`](../app/Services/Estado/)). 002: Policies, Form Requests y Services del área `Acceso`. 003: Policies ([`app/Policies/Portafolio/`](../app/Policies/Portafolio/)), Form Requests ([`app/Http/Requests/Portafolio/`](../app/Http/Requests/Portafolio/)) y Services ([`app/Services/Portafolio/`](../app/Services/Portafolio/)) |
| R-6.2 | Blade con Tailwind CSS y librería de gráficos en JavaScript para el CMI | 001, 005 | cumplido | 001: vistas Blade con Tailwind CSS 4. 005: gráficas con Chart.js ([`graficas.js`](../resources/js/cmi/graficas.js), [`package.json`](../package.json)) |
| R-6.3 | MongoDB con `mongodb/laravel-mongodb`; modelo de documentos e índices documentados | 001, 003 | cumplido | 001: conexión y página de estado. 003: modelo de documentos con lo que se embebe y lo que se referencia, e índices justificados ([`data-model.md`](../specs/003-portafolio-fases/data-model.md)); índices comprobados ([`IndicesPortafolioTest`](../tests/Feature/Portafolio/IndicesPortafolioTest.php), [`IndicesContratosTest`](../tests/Feature/Portafolio/Contratos/IndicesContratosTest.php), [`RendimientoPortafolioTest`](../tests/Feature/Portafolio/RendimientoPortafolioTest.php)) |
| R-6.4 | Pest o PHPUnit, unitarios e integración; cobertura ≥ 80 % en lógica de negocio y Policies | 001, todas | en curso | Pest con `--coverage --min=80` en [`composer.json`](../composer.json) (`composer test`) y en [`ci.yml`](../.github/workflows/ci.yml); tests en [`tests/Unit/`](../tests/Unit/) y [`tests/Feature/`](../tests/Feature/). Se cumple cuando las specs con Policies (002 en adelante) mantengan el umbral |
| R-6.5 | Docker Compose con la aplicación, MongoDB y SonarQube | 001 | cumplido | [`compose.yaml`](../compose.yaml) (SonarQube en el perfil `calidad`); arranque desde un clon limpio en 35 s (spec 001, T059) |
| R-6.6 | Docker Compose con Prometheus y Grafana | 011 | pendiente | |

## §7. Pipeline de CI/CD

| ID | Requisito | Spec | Estado | Evidencia |
|---|---|---|---|---|
| R-7.1 | Build y análisis estático (Pint, Larastan) en cada PR | 001 | cumplido | [PR #4](https://github.com/magomez36/pmbok-gestor-proyectos/pull/4) y [`ci.yml`](../.github/workflows/ci.yml) |
| R-7.2 | Tests con informe de cobertura en cada PR | 001 | cumplido | [PR #4](https://github.com/magomez36/pmbok-gestor-proyectos/pull/4) y [`ci.yml`](../.github/workflows/ci.yml) |
| R-7.3 | SonarQube con cobertura y Quality Gate que bloquea el merge | 001 | cumplido | [PR #4](https://github.com/magomez36/pmbok-gestor-proyectos/pull/4) (Quality Gate aprobado) y [PR #5](https://github.com/magomez36/pmbok-gestor-proyectos/pull/5) (Quality Gate fallido, merge bloqueado) |
| R-7.4 | Monitoreo: entorno efímero, prueba de carga y métricas con Prometheus; panel de Grafana | 011 | pendiente | |
| R-7.5 | Comentario automático en el PR: tests, cobertura y Quality Gate con enlace | 001 | cumplido | [PR #4](https://github.com/magomez36/pmbok-gestor-proyectos/pull/4) y [`ci.yml`](../.github/workflows/ci.yml) (comentario sticky) |
| R-7.6 | Comentario automático en el PR: métricas de Prometheus y panel de Grafana | 011 | pendiente | |
| R-7.7 | Al hacer merge a `main`: imagen, despliegue, paneles y alertas en producción | 011 | pendiente | |

## §8. Criterios de aceptación

| ID | Requisito | Spec | Estado | Evidencia |
|---|---|---|---|---|
| R-8.1 | Un gerente no puede ver ni modificar proyectos no asignados (con tests) | 002, 003 | cumplido | 002: la regla responde 404 al gerente con un proyecto ajeno y lo registra ([`PoliticaDeProyectoTest`](../tests/Feature/Acceso/Proyectos/PoliticaDeProyectoTest.php)). 003: probado sobre el modelo `Proyecto` real en cada ruta del área ([`AislamientoProyectosTest`](../tests/Feature/Portafolio/AislamientoProyectosTest.php), [`ListadoProyectosTest`](../tests/Feature/Portafolio/ListadoProyectosTest.php)) |
| R-8.2 | No se avanza de fase sin entregables obligatorios y aprobación registrada | 003 | cumplido | 003: [`MotorFasesTest`](../tests/Feature/Portafolio/Fases/MotorFasesTest.php), [`FasesHttpTest`](../tests/Feature/Portafolio/FasesHttpTest.php), [`EstadoFaseTest`](../tests/Feature/Portafolio/Fases/EstadoFaseTest.php) |
| R-8.3 | Los cambios aprobados actualizan la línea base y quedan en la auditoría | 008 | cumplido | 008: la aprobación crea la versión nueva, conserva la anterior y registra la decisión y cada versión en la bitácora, en una transacción ([`CambiosServiceTest`](../tests/Feature/Control/CambiosServiceTest.php)) |
| R-8.4 | Los CMI calculan bien los KPIs de §4, con tests sobre el cálculo de EVM | 008, 010 | cumplido | 008: cálculo del valor ganado y de los 14 KPIs con casos conocidos ([`CalculoValorGanadoTest`](../tests/Unit/Control/CalculoValorGanadoTest.php), [`CalculadoraIndicadoresTest`](../tests/Feature/Control/CalculadoraIndicadoresTest.php)). 010: el CMI muestra los valores de esa implementación ([`PerspectivasProyectoTest`](../tests/Feature/Cmi/PerspectivasProyectoTest.php)) |
| R-8.5 | Cada PR muestra el comentario de §7.5 y el Quality Gate bloquea el merge si falla | 001, 011 | en curso | |
| R-8.6 | La aplicación pasa una revisión WCAG 2.2 AA | 012 | pendiente | |
| R-8.7 | Datos de demostración: 1 superadmin, 3 gerentes y 5 proyectos en distintas fases y salud | 012 | pendiente | |

## §9. Entregables

| ID | Requisito | Spec | Estado | Evidencia |
|---|---|---|---|---|
| R-9.1 | Código fuente con README (instalación, Docker Compose, variables de entorno) | 001, 012 | en curso | |
| R-9.2 | Diagrama de arquitectura y modelo de datos de MongoDB | 003, 012 | en curso | 003: modelo de datos de MongoDB con su mapa de entidades en Mermaid ([`data-model.md`](../specs/003-portafolio-fases/data-model.md)). Falta el diagrama de arquitectura de la 012 |
| R-9.3 | Configuración del pipeline y de SonarQube | 001 | cumplido | [PR #4](https://github.com/magomez36/pmbok-gestor-proyectos/pull/4) y [`ci.yml`](../.github/workflows/ci.yml) y [`sonar-project.properties`](../sonar-project.properties) |
| R-9.4 | Configuración de Prometheus y de los paneles de Grafana | 011 | pendiente | |
| R-9.5 | Usuarios de prueba y guía breve de uso por rol | 012 | pendiente | |

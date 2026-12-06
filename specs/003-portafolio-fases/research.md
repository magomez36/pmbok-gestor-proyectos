# Research: Portafolio, motor de fases y contratos del dominio (spec 003)

Registro de decisiones de la spec 003. Formato de cada una: **Decisión**, **Justificación** y **Alternativas descartadas**. Las decisiones D-01 a D-05 vienen de `/speckit-clarify`; el resto, de `/speckit-plan`. Manuel autorizó el modo autónomo: en cada caso se adoptó la opción recomendada salvo que contradijera `prompt.md` o la constitución.

**Revisión del punto de control 1 (2026-12-06).** Manuel corrigió D-01 y D-02 porque contradecían `prompt.md` §2 ("Superadmin: … ver todos los proyectos en modo lectura"; "Administrador: gestionar de forma completa e independiente solo los proyectos que tiene asignados"). Se revisaron con ellas D-10, D-13, D-14, D-18, D-19 y D-20. Aprobó D-03, D-04 y D-12, y asignó la pantalla de catálogos de valores a la spec 010 (D-22).

Base técnica heredada de las specs 001 y 002 y del sistema de diseño, sin cambios de versión: Laravel 13.45, PHP 8.4, `mongodb/laravel-mongodb` 5.12.2, Pest 5, Larastan 3 (nivel 6), Pint, Tailwind CSS 4 y MongoDB 8 como réplica de un nodo (transacciones). **Esta spec no añade paquetes de Composer ni de npm.**

## Decisiones de /speckit-clarify

### D-01. Quién realiza y aprueba el paso de fase (revisada)
- **Decisión:** el **gerente asignado** realiza el paso de fase cuando los entregables obligatorios de la fase actual están completos, y en ese momento **registra la aprobación obtenida**: fecha de la aprobación (no posterior a hoy), nombre y rol de quien aprobó (por ejemplo, "Rosa Vega, sponsor" o "Comité de dirección") y un comentario, todos obligatorios. El sistema guarda además quién registró el paso y cuándo. No hay solicitud pendiente ni resolución por la PMO. En la regla de acceso de la 002, avanzar es *gestionar* (solo el gerente asignado; el Superadmin recibe 403 de solo lectura).
- **Justificación:** `prompt.md` §2 da al Superadmin acceso de **solo lectura** a los proyectos y al gerente la gestión **completa e independiente** de los suyos; `prompt.md` §3 pide que el paso quede con "la aprobación registrada (fecha, responsable y comentario)", sin decir que la apruebe la PMO. Quien aprueba en la práctica (sponsor, comité) no es usuario del sistema, así que su aprobación se registra como dato.
- **Versión inicial descartada:** el gerente solicitaba y la PMO aprobaba o rechazaba. Contradecía `prompt.md` §2 (la PMO actuaba sobre el contenido del proyecto).
- **Alternativas descartadas:** que el sponsor sea usuario del sistema (un tercer rol que `prompt.md` no pide); avanzar sin datos de aprobación (incumple `prompt.md` §3).

### D-02. Retroceso de fase (revisada)
- **Decisión:** el **gerente asignado** puede devolver un proyecto **en curso** a la fase **inmediatamente anterior**, tras una página de confirmación y con un motivo obligatorio. Queda en el historial (tipo `retroceso`) y en la bitácora. Nunca se saltan fases (ni hacia delante ni hacia atrás) y un proyecto cerrado no retrocede. Los entregables ya completos de la fase a la que se vuelve **no** se reabren solos.
- **Justificación:** `plan.md` dice "no se puede saltar ni retroceder de fase sin un registro": el retroceso con registro es legítimo (por ejemplo, un cambio de alcance que obliga a replanificar), y gestionar el ciclo de vida del proyecto es del gerente (`prompt.md` §2). Limitarlo a una fase evita usarlo como salto.
- **Versión inicial descartada:** retroceso solo por la PMO (contradice `prompt.md` §2).
- **Alternativas descartadas:** prohibir todo retroceso (un proyecto mal planificado no podría corregirse sin tocar la base de datos); permitir retroceder a cualquier fase (equivale a un salto hacia atrás).

### D-03. Estado "En pausa"
- **Decisión:** estados `en_curso`, `en_pausa` y `cerrado`. El Superadmin pausa o reanuda desde la edición del proyecto (campo "Estado", solo en curso ↔ en pausa). En pausa no se puede avanzar ni retroceder de fase. El trabajo del gerente en las fases (specs 004-010) no cambia. `cerrado` solo llega al aprobar el paso de la fase de Cierre y es final.
- **Justificación:** el portafolio pide filtrar "por estado" y la demostración pide proyectos en estados distintos; "en pausa" es habitual en una PMO (falta de presupuesto, prioridades). Pausar es editar un dato general del proyecto (lo que `prompt.md` §2 permite al Superadmin). Limitar sus efectos al motor de fases evita que las specs de la Ola 2 tengan que comprobarlo.
- **Alternativas descartadas:** usar la salud (verde, amarillo, rojo) como "estado" (la calculan las specs 005 y 010, no es un dato del portafolio); añadir "cancelado" (sin requisito en `prompt.md`; se puede añadir con un PR de contrato).

### D-04. Modos de cumplimiento de los entregables
- **Decisión:** cada entregable definido tiene un `modo`:
  - `automatico`: los del catálogo inicial. Los marca la spec dueña (campo `spec`) llamando al servicio `EntregablesDeFase` cuando se cumple su regla, y los vuelve a abrir si deja de cumplirse. La interfaz no ofrece marcarlos a mano.
  - `manual`: los que crea el Superadmin. El gerente asignado los marca como completos con un comentario obligatorio y puede reabrirlos con un motivo obligatorio.
- **Justificación:** el criterio de la 004 ("con el acta aprobada y al menos un interesado registrado, la fase cumple sus entregables obligatorios") exige que el cumplimiento lo decida la regla de cada spec, no una casilla. Los entregables propios de la organización no tienen spec que los compruebe, así que solo pueden ser manuales.
- **Alternativas descartadas:** que todo sea manual (el gerente podría marcar el acta como hecha sin acta); que el motor consulte a cada spec con un verificador registrado en el contenedor (las specs 004-009 no pueden tocar `AppServiceProvider` según la tabla de propiedad de archivos, y obliga a recalcular en cada pantalla).

### D-05. Umbrales de salud por defecto
- **Decisión:** salud = peor de CPI y SPI: verde ≥ 0,95; amarillo ≥ 0,85 y < 0,95; rojo < 0,85. Sin mediciones (antes de Ejecución), verde. Los umbrales quedan en el catálogo inicial de indicadores (`indicadores_kpi`), donde la 010 los hará configurables.
- **Justificación:** son valores habituales de control con valor ganado (desviaciones del 5 % y del 15 %). Fijarlos en el catálogo permite que la 005 use "umbrales por defecto" y que los datos de prueba tengan una salud comprobable.
- **Alternativas descartadas:** guardar la salud como un campo del proyecto (dato derivado que se desincronizaría); dejar los umbrales para la 005 (los datos de prueba no tendrían una salud verificable).

## Decisiones de /speckit-plan

### D-06. Organización del código por áreas
- **Decisión:** todo lo funcional va en el área **`Portafolio`**: `App\Http\Controllers\Portafolio`, `App\Http\Requests\Portafolio`, `App\Policies\Portafolio`, `App\Services\Portafolio` (con el subespacio `Fases` para el motor), `resources/views/portafolio/`, `routes/web/portafolio.php` y `tests/{Feature,Unit}/Portafolio/`. Los contratos del dominio van en `app/Models/` (modelos), `app/Models/Enums/` (enumeraciones), `app/Models/Concerns/` (trait común), `app/Contracts/Indicadores/` (interfaz EVM/KPIs y sus objetos de valor), `database/factories/`, `database/seeders/Portafolio/`, `database/migrations/` y `tests/Dobles/` (doble de prueba del servicio de indicadores).
- **Justificación:** es la convención de áreas de la 001 (research D-21) y la fila de la 003 en `AGENTS.md`. Las enumeraciones en una subcarpeta evitan mezclar ~20 enums con ~25 modelos; `Rol` se queda donde está (contrato de la 002).
- **Alternativas descartadas:** un área por concepto (`Proyectos`, `Fases`, `Configuracion`): fragmenta una spec pequeña en archivos de rutas y carpetas de tests sin ganancia; poner el doble en `app/` (código de pruebas en producción).

### D-07. Identificadores y referencias entre documentos
- **Decisión:** las claves ajenas (`proyecto_id`, `gerente_id`, `miembro_id`, …) se guardan como **cadena** con el `_id` hexadecimal del documento referenciado, igual que `gerente_id` en la 002. Las relaciones de Eloquent (`belongsTo`, `hasMany`) usan esas cadenas; `laravel-mongodb` convierte la cadena a `ObjectId` al buscar por `_id`. Se comprueba con un test de relaciones.
- **Justificación:** coherencia con `AccesoProyectos`, que compara `gerenteAsignadoId()` como cadena; las consultas y los índices usan un único tipo.
- **Alternativas descartadas:** guardar `ObjectId` (mezcla de tipos con la 002 y casts en cada modelo).
- **Ajuste en la implementación:** laravel-mongodb 5 renombra por defecto `id` a `_id` dentro de los subdocumentos, lo que rompería `{id, nombre}` y `transiciones[].id`. Se desactiva con `'rename_embedded_id_field' => false` en la conexión `mongodb` de `config/database.php` (archivo de la 001, mismo responsable; D-26). El `id` del documento raíz sigue siendo el alias de `_id`.

### D-08. Dinero en centavos enteros
- **Decisión:** todos los importes se guardan como **enteros en centavos de dólar** en campos con sufijo `_centavos`. `App\Support\Dinero::formatear(int $centavos)` los muestra ("$ 12.345,67"). Los índices (CPI, SPI) son `float`.
- **Justificación:** sumar y comparar costos con `float` acumula errores de redondeo (0,1 + 0,2), y los KPIs del presupuesto se basan en sumas. Los enteros son exactos y MongoDB los indexa sin conversiones.
- **Alternativas descartadas:** `float` (errores de redondeo); `Decimal128` (el cast `decimal` de Laravel lo guarda como cadena en MongoDB y no se puede sumar en agregaciones).

### D-09. Fechas sin hora
- **Decisión:** los campos que son un día del calendario (fechas planificadas, fecha de un registro de horas, fecha de corte) se guardan con el cast `immutable_date` (medianoche UTC del día escrito) y no se convierten de zona al mostrarlos. Los momentos (`*_en`) se guardan en UTC con `immutable_datetime` y se muestran con `x-ui.fecha` en la zona de presentación.
- **Justificación:** un día del calendario no tiene zona: el 15 de marzo es el 15 de marzo en Loja y en UTC. Convertirlo lo movería al día anterior.
- **Alternativas descartadas:** cadenas `AAAA-MM-DD` (no se pueden comparar con fechas en consultas de rango sin conversión).

### D-10. Proyecto: qué se embebe (revisada)
- **Decisión:** el documento `proyectos` embebe el **historial de fases** (`transiciones`, lista de subdocumentos de solo añadir). No embebe ni el estado de los entregables ni la información de las fases. **No hay solicitud pendiente** (D-01). La protección contra dos cambios de fase simultáneos (dos pestañas, doble envío) es una **actualización condicional atómica**: el formulario envía la fase que el gerente estaba viendo y la escritura solo se aplica si el documento sigue en esa fase y en curso (`where fase = X and estado = en_curso`); si no modifica ningún documento, la fase ya cambió (FR-022).
- **Justificación:** el historial está acotado (decenas de entradas en toda la vida del proyecto), lo escribe solo el motor y se lee siempre con el proyecto (detalle e indicador). La actualización condicional sobre un único documento garantiza FR-022 sin bloqueos. El resto de la información la escriben otras specs: embeberla haría que la 004-010 modificaran el documento del portafolio y provocaría escrituras concurrentes sobre él.
- **Alternativas descartadas:** colección `transiciones_fase` aparte (dos escrituras para un dato que siempre se lee junto); un campo de versión para bloqueo optimista (la fase ya identifica el estado esperado); embeber todo el proyecto en un documento (documento de varios MB, escritores concurrentes y sin índices por tipo de información).

### D-11. Estado de los entregables: colección aparte
- **Decisión:** colección `entregables_proyecto` con un documento por (proyecto, clave), índice único en `{proyecto_id, clave}`. Se crea al completar o reabrir por primera vez (*upsert*); si no existe, el entregable está pendiente.
- **Justificación:** lo escriben seis specs (003 a 009) en momentos distintos; en una colección aparte cada escritura toca un documento pequeño y no compite con la edición del proyecto. El listado del portafolio cuenta los completos de una página de proyectos con una sola consulta `whereIn`.
- **Alternativas descartadas:** embeberlo en `proyectos` (escrituras concurrentes de varias specs sobre el mismo array con riesgo de pérdida de actualizaciones).

### D-12. Catálogo de entregables: colección global sembrada por migración
- **Decisión:** colección `definiciones_entregables` (clave única y estable, p. ej. `inicio.acta_constitucion`). El catálogo inicial (`App\Services\Portafolio\Fases\CatalogoInicial`) se siembra con una **migración de datos** idempotente (inserta solo las claves que faltan, nunca pisa los cambios del Superadmin), así que existe en todos los entornos, incluida producción. El mismo servicio siembra el catálogo de indicadores y los catálogos de valores (D-22). Los tests que lo necesitan lo siembran en `beforeEach` (TruncaMongo vacía las colecciones).
- **Justificación:** el motor no funciona sin catálogo y los seeders solo se ejecutan en local y testing. Una migración se ejecuta sola en el arranque del contenedor (`entrypoint.sh` → `migrate --force`).
- **Alternativas descartadas:** catálogo en código (enum o config): el Superadmin no podría configurarlo (FR-014); seeder ejecutado a mano en producción (fácil de olvidar).
- **Configuración en vivo:** los cambios del Superadmin se aplican a la fase actual de todos los proyectos al momento. Las fases ya superadas no se reevalúan: la transición guarda la lista de entregables obligatorios completos en el momento del paso.

### D-13. Motor de fases: servicios y garantías (revisada)
- **Decisión:** `App\Services\Portafolio\Fases\MotorFases` con `estado()`, `pasosDelIndicador()`, `avanzar()` y `retroceder()`; y `EntregablesDeFase` con `completar()`, `reabrir()` (modo automático, para las specs 004-009), `completarManual()` y `reabrirManual()` (modo manual, para el gerente). `avanzar()` recibe la fase esperada y un objeto de valor `AprobacionFase` (fecha, nombre, rol y comentario); en la fase de Cierre, avanzar es cerrar el proyecto. Reglas:
  - Cada operación del motor abre **una** transacción (`DB::connection('mongodb')->transaction(…, 3)`, con 3 intentos ante conflictos transitorios) que incluye el cambio y su entrada de auditoría (FR-030 de la 002).
  - `EntregablesDeFase::completar()` y `reabrir()` **no abren transacción**: participan en la de la spec que llama, como `Auditoria::registrar()` (las transacciones no se anidan, D-14 de la 002). `completarManual()` y `reabrirManual()` sí la abren (las llama un controlador de la 003).
  - `avanzar()` y `retroceder()` son actualizaciones condicionales sobre la fase esperada y el estado `en_curso`; si no modifican ningún documento, lanzan "La fase del proyecto cambió mientras tanto. Revisa la situación actual antes de volver a intentarlo." (FR-022). Los entregables obligatorios se comprueban dentro de la transacción.
  - Las reglas incumplidas se lanzan como `ValidationException` con un mensaje en español en el campo `fase`, como en la 002; los usos indebidos desde código (clave inexistente, modo equivocado) lanzan `LogicException`.
- **Justificación:** mantiene el patrón de la 002 (Service + transacción + auditoría) y deja a las specs de la Ola 2 una API de dos métodos que funciona dentro de su propia transacción.
- **Alternativas descartadas:** eventos de dominio que el motor escucha (más indirección para dos operaciones); máquina de estados con un paquete (dependencia innecesaria para una secuencia fija de cinco fases).

### D-14. Autorización sobre el modelo `Proyecto` (revisada)
- **Decisión:** `App\Policies\Portafolio\ProyectoPolicy extends PoliticaDeProyecto` (contrato de la 002), registrada con `Gate::policy(Proyecto::class, …)` en `AppServiceProvider`. Habilidades:

  | Habilidad | Regla | Denegación |
  |---|---|---|
  | `viewAny` | usuario activo (el listado se filtra con `limitarConsulta`) | — |
  | `create` | Superadmin | 403 |
  | `view` | `AccesoProyectos::ver` | 404 gerente ajeno |
  | `administrar` (editar datos generales, gerente y estado) | `AccesoProyectos::administrar` y proyecto no cerrado | 403 gerente o cerrado / 404 ajeno |
  | `cambiarFase` (avanzar y retroceder), `gestionarEntregables` | `AccesoProyectos::gestionar` | 403 Superadmin (solo lectura) / 404 ajeno |

  `DefinicionEntregablePolicy` (Superadmin para todo; sin `delete`). Las denegaciones quedan en la bitácora con el mecanismo de la 002 (`RegistroDenegaciones`).
- **Justificación:** reutiliza la regla única (constitución, principio II) y cumple R-8.1 sobre el modelo real. Las acciones del Superadmin sobre un proyecto son exactamente las de `prompt.md` §2 (crear, datos generales y gerente); todo lo demás es del gerente. Que un proyecto cerrado no se pueda editar se expresa en la Policy para que la pantalla de edición tampoco se abra.
- **Alternativas descartadas:** comprobar el rol en los controladores (duplicaría la regla).

### D-15. Contratos del dominio: estructura común
- **Decisión:** 25 modelos nuevos en `app/Models/` (lista y campos en [data-model.md](data-model.md)). Todos extienden `MongoDB\Laravel\Eloquent\Model`, usan `protected $connection = 'mongodb'`, una colección en español y en plural, `$fillable` explícito, `casts()` con enums y fechas, y `HasFactory`. Los que pertenecen a un proyecto usan el trait `App\Models\Concerns\PerteneceAProyecto` (relación `proyecto()` e implementación de `AsignadoAGerente` delegando en el proyecto), así que se autorizan con los Gates `proyecto.*` sin Policy propia. Las listas acotadas se guardan como arrays de subdocumentos con su forma documentada en PHPDoc (`@property list<array{…}>`); no se usan `embedsMany` ni objetos de valor en los modelos de contrato.
- **Justificación:** contratos estables y fáciles de leer para Valentina y Davide; Larastan comprueba los tipos documentados; un trait evita repetir la regla de acceso en 20 modelos.
- **Alternativas descartadas:** `embedsMany` de `laravel-mongodb` (relaciones con API propia que no conoce el resto del equipo y que complican las factories); sin `$fillable` (asignación masiva abierta).
- **Sin lógica de negocio:** los modelos no calculan nada (ni la severidad de un riesgo ni el avance): esos campos se guardan y los calcula la spec dueña. Las factories sí los rellenan de forma coherente (p. ej. `severidad = probabilidad × impacto`).

### D-16. Interfaz del servicio de valor ganado y KPIs
- **Decisión:** `App\Contracts\Indicadores\ServicioIndicadores` con tres métodos (`valorGanado`, `kpisDeProyecto`, `kpisDePortafolio`) y objetos de valor inmutables `ValorGanado`, `KpisProyecto` y `KpisPortafolio` en el mismo espacio de nombres. Importes en centavos (`int`), índices en `float`, y `null` cuando un valor no se puede calcular (división por cero, sin datos). **No hay binding en el contenedor** en la 003: la 008 añade `bind(ServicioIndicadores::class, …)` en `AppServiceProvider` (archivo que su fila de `AGENTS.md` ya le permite tocar). Firma completa en [contracts/indicadores.md](contracts/indicadores.md).
- **Justificación:** un contrato tipado que Larastan verifica en las tres specs que lo tocan (005, 008, 010). Dejar el binding a la 008 hace que un uso accidental antes de tiempo falle de forma explícita en lugar de devolver datos falsos en producción.
- **Alternativas descartadas:** arrays asociativos (sin tipos, errores de clave en tiempo de ejecución); una interfaz por KPI (catorce métodos que se calculan juntos).

### D-17. Doble de prueba del servicio de indicadores
- **Decisión:** `Tests\Dobles\Indicadores\ServicioIndicadoresDePrueba` implementa la interfaz con **casos numéricos conocidos** (`CasosConocidos::enPlan()`, `::sobrecosto()`, `::retrasado()`), calculados a mano y comprobados en un test con las fórmulas estándar (CV = EV − AC, CPI = EV / AC, EAC = BAC / CPI…). Permite fijar el resultado por proyecto (`fijar($proyecto, $kpis)`) y registra las llamadas. Se instala en un test con `$this->app->instance(ServicioIndicadores::class, $doble)`.
- **Justificación:** el ADR 0001 pide que la 010 (y la 005) prueben el CMI con un doble hasta que la 008 esté en `main`. Los valores comprobados con las fórmulas evitan que el doble y la implementación real discrepen; el test de integración de la 010 lo confirmará después.
- **Alternativas descartadas:** un mock de Mockery en cada test (cada spec inventaría sus números); poner las fórmulas en los objetos de valor (lógica de negocio de la 008 en el contrato).

### D-18. Datos de demostración y coherencia
- **Decisión:** `database/seeders/Portafolio/` contiene `CatalogoInicialSeeder` (todos los entornos; llama a `CatalogoInicial`) y `ProyectosDemostracionSeeder` (solo `local` y `testing`, lista de entornos permitidos como en la 002), que crea 5 proyectos con datos fijos y realistas (no aleatorios) mediante las factories:

  | Código | Proyecto | Gerente | Fase | Estado | Salud (CPI, SPI) | Para demostrar |
  |---|---|---|---|---|---|---|
  | `PRY-001` | Portal de admisiones en línea | Carlos Ruiz | Inicio | En curso | Verde (sin mediciones) | Falta el acta aprobada |
  | `PRY-002` | App móvil de bienestar estudiantil | Ana Torres | Planificación | En curso | Verde (sin mediciones) | Lista para pasar a Ejecución |
  | `PRY-003` | Sistema de gestión de laboratorios | Diego Paredes | Ejecución | En curso | Rojo (0,82; 0,93) | Sobrecosto |
  | `PRY-004` | Migración del ERP académico | Carlos Ruiz | Seguimiento y control | En pausa | Amarillo (0,97; 0,89) | Retraso y cambio pendiente |
  | `PRY-005` | Plataforma de biblioteca digital | Ana Torres | Cierre | Cerrado | Verde (1,01; 1,00) | Ciclo completo |

  Cada proyecto tiene la información de las fases que ya recorrió, y sus entregables del catálogo completos o pendientes según su situación. Las fechas son relativas a "hoy" para que la demostración parezca actual. Los importes se eligen para que la **regla de referencia** del valor ganado ([contracts/indicadores.md](contracts/indicadores.md#regla-de-referencia-para-los-datos-de-prueba)) dé esos CPI y SPI, y las mediciones guardadas (`mediciones_kpi`) los reflejan; un test recalcula PV, EV y AC con esa regla a partir de los datos crudos. Es idempotente: si el código del proyecto existe, se salta ese proyecto entero.
- **Justificación:** cumple `prompt.md` §8 (1 superadmin, 3 gerentes y 5 proyectos en distintas fases y salud) y SC-006. Datos fijos permiten tests y demostraciones reproducibles; las factories siguen siendo aleatorias para los tests de cada spec.
- **Alternativas descartadas:** datos aleatorios (la salud no sería predecible); dejar los 5 proyectos para la 012 (la 012 los revisa y amplía con su propio seeder de demostración, `database/seeders/Demo/`).

### D-19. Pantalla de inicio y layout (revisada)
- **Decisión:** `InicioController` (área `Acceso`, de la 002) recibe un nuevo servicio `App\Services\Portafolio\ResumenPortafolio` y pasa a las vistas del panel: al Superadmin, el número de proyectos por fase y los 5 cambios de fase más recientes (proyectos ordenados por `fase_iniciada_en`); al gerente, sus proyectos con la fase y qué falta. Las tarjetas "Portafolio" y "Mis proyectos" pasan a enlaces reales; el cuadro de mando sigue como estado vacío (spec 005). El menú del layout añade "Portafolio" (Superadmin) / "Mis proyectos" (gerente) y "Entregables por fase" (Superadmin).
- **Justificación:** FR-025 y FR-026 piden datos reales en la portada. Sin solicitudes que resolver (D-01), lo útil para la PMO en modo lectura es ver qué se movió. Los archivos son de la 002 y del layout, del mismo responsable (Manuel): se declaran en D-26.
- **Alternativas descartadas:** un *view composer* para no tocar el controlador (oculta de dónde vienen los datos del panel).

### D-20. Indicador de progreso del ciclo de vida reutilizable
- **Decisión:** la vista parcial `resources/views/portafolio/partes/progreso-ciclo.blade.php` recibe `$proyecto`, obtiene el estado con `@inject('motor', MotorFases::class)` y pinta `x-ui.progreso-fases`. Toda pantalla de un proyecto (de esta spec y de las 004-009) la incluye en `@section('progreso-ciclo')`. El estado de cada paso: completada (fase anterior a la actual, o todas si el proyecto está cerrado), actual y pendiente; el detalle de la actual dice "Faltan N entregables obligatorios: …", "Lista para pasar a {fase}" (o "Lista para cerrar el proyecto"), "Proyecto en pausa" o "Proyecto cerrado".
- **Justificación:** un único punto de verdad para FR-023 y R-5.4 que las otras specs reutilizan con una línea, sin repetir lógica en sus controladores.
- **Alternativas descartadas:** que cada controlador calcule los pasos (duplicación en siete specs).

### D-21. Pantallas y componentes
- **Decisión:** todas las vistas usan solo componentes del sistema de diseño: `x-ui.encabezado-pagina`, `x-ui.migas`, `x-ui.barra-filtros`, `x-ui.tabla` con estado vacío, `x-ui.paginacion`, `x-ui.insignia` (fase y estado), `x-ui.datos`, `x-ui.tarjeta`, `x-ui.alerta`, `x-ui.fecha`, `x-ui.confirmacion` (retroceso y cierre, en página propia) y los `x-formulario.*`. El diseño está congelado: no se proponen componentes nuevos. Se consulta la skill `modern-web-guidance` al escribir las vistas.
- **Justificación:** reglas de `AGENTS.md` → "Sistema de diseño" y `composer estilos` en el CI.

### D-22. Catálogos de valores (tipos de riesgo y otros)
- **Decisión:** colección `catalogos` con un documento por catálogo (`tipo` único: `tipos_riesgo`, `categorias_presupuesto`, `categorias_leccion`, `tipos_costo`) y sus `valores` embebidos (`[{clave, nombre, activo}]`), sembrados por `CatalogoInicial`. Los modelos de contrato guardan la **clave** del valor. En esta spec no hay pantalla para editarlos: **Manuel la asignó a la spec 010** (punto de control 1), junto con la de umbrales de los indicadores.
- **Justificación:** `prompt.md` §2 dice que el Superadmin define catálogos (R-2.5, compartido entre la 003 y la 010). La estructura y los valores iniciales son contrato; la pantalla de edición la construye la 010.
- **Alternativas descartadas:** enums PHP para todo (el Superadmin no podría cambiarlos); una colección por catálogo (cuatro colecciones casi vacías).

### D-23. Índices
- **Decisión:** dos migraciones crean los índices: `2026_12_06_000001_crear_indices_de_portafolio.php` (proyectos, definiciones, estado de entregables, catálogos e indicadores) y `2026_12_06_000002_crear_indices_de_contratos.php` (información del proyecto). Todo índice de una colección hija empieza por `proyecto_id` (todas las consultas de las specs se hacen dentro de un proyecto). Detalle y justificación de cada uno en [data-model.md](data-model.md#índices). Un test comprueba con `explain` que los filtros del portafolio usan un índice (como `RendimientoAuditoriaTest` en la 002), en lugar de medir tiempos en CI.
- **Justificación:** `prompt.md` §6 pide documentar los índices; SC-004 (1 000 proyectos < 2 s) depende de no recorrer la colección entera.

### D-24. Issues nuevos de SonarQube en el CI
- **Decisión:**
  - En el paso "Leer el Quality Gate…" del workflow se consulta además `api/issues/search?componentKeys=…&pullRequest=N&resolved=false&ps=100` y se guarda en `build/sonar/resumen.json` (clave `issues`). En un análisis de PR, SonarQube Cloud solo informa de los issues del código nuevo del PR, así que no cuenta los de `main`.
  - Nuevo comando `php artisan calidad:verificar-issues-sonar --sonar=build/sonar/resumen.json`: termina con 1 si hay **cualquier** issue nuevo (cualquier severidad o tipo) o si el dato **no está disponible** (falla cerrado), y con 0 si hay 0. Lo ejecuta un paso nuevo "Issues nuevos de SonarQube" (solo en PR), que entra en el "Resultado final".
  - `LectorSonar` lee el total y los primeros issues (severidad, mensaje, archivo y línea); `ResumenPr` añade la fila "Issues nuevos de SonarQube" (✅ 0 / ❌ N) y un desplegable con la lista y el enlace a los issues del PR.
  - La Definición de Terminado de `CONTRIBUTING.md`, `AGENTS.md` y `plan.md` §1 añade "0 issues nuevos de SonarQube".
  - Los *security hotspots* no son issues: no cuentan aquí (los revisa el Quality Gate).
- **Justificación:** el Quality Gate por defecto de SonarQube Cloud tolera issues de severidad baja en el código nuevo; Manuel quiere 0. Hacerlo en el pipeline, y no en la configuración del Quality Gate, no depende del plan de SonarQube Cloud y queda versionado y probado. Los issues existentes de `main` no se tocan.
- **Alternativas descartadas:** cambiar el Quality Gate en la web de SonarQube Cloud (configuración fuera del repositorio, sin tests); usar la medida `new_violations` sola (no da la lista para el comentario).

### D-25. Documentación para el equipo
- **Decisión:** `docs/contratos.md` es la guía para Valentina y Davide: qué modelos, factories, seeders, servicios (auditoría, fechas, dinero, motor de fases, acceso por proyecto) e interfaces pueden usar, con ejemplos; cómo registrar y completar entregables en el motor; cómo incluir el indicador de progreso; cómo usar el doble de indicadores; y la regla de que los contratos solo cambian en un PR propio. Los contratos técnicos detallados quedan en `specs/003-portafolio-fases/contracts/` y `data-model.md`, enlazados desde la guía. `AGENTS.md` completa la tabla "Propiedad de archivos" con las carpetas concretas de cada spec 004-012.
- **Justificación:** el ADR 0001 hace de la 003 el punto de partida de la Ola 2; una guía corta evita que cada persona lea toda la carpeta de la spec.

### D-26. Archivos compartidos o de otras specs que se modifican
- **Decisión:** además de los propios de la fila de la 003 en `AGENTS.md`, se modifican (todos del mismo responsable, Manuel):
  - De la 002: `app/Http/Controllers/Acceso/InicioController.php` y `resources/views/acceso/panel/{superadmin,gerente}.blade.php` (portada, D-19); `tests/Feature/Acceso/InicioTest.php` (los avisos de "próximamente" del portafolio cambian).
  - Compartidos permitidos a la 003: `app/Providers/AppServiceProvider.php` (Policies), `resources/views/layouts/app.blade.php` (menú), `database/seeders/DatabaseSeeder.php`.
  - De la 001 (configuración): `config/database.php` (`rename_embedded_id_field`, D-07) y `phpunit.xml` (`memory_limit` de 512 MB: con unos 850 tests, el informe de cobertura superaba los 128 MB del contenedor).
  - De la 001 (área `Calidad` y CI, D-24): `.github/workflows/ci.yml`, `app/Services/Calidad/{LectorSonar,ResultadoPipeline,ResumenPr}.php`, `app/Console/Commands/Calidad/ResumenPrCommand.php`, un comando nuevo `VerificarIssuesSonarCommand.php` y sus tests y fixtures; `.github/pull_request_template.md` (casilla "0 issues nuevos de SonarQube"). `composer.json` no cambia.
  - Documentación: `AGENTS.md`, `CONTRIBUTING.md`, `plan.md` (§1, DoD), `CLAUDE.md`, `README.md` (datos de demostración), `docs/trazabilidad.md`, `docs/contratos.md` (nuevo).
  - Nuevo en `app/Support/`: `Dinero.php` (D-08), que se añade a la fila de la 003.
- **Justificación:** `AGENTS.md` exige declarar en el PR los archivos ajenos; todos son de Manuel.

### D-27. Rendimiento y paginación del portafolio
- **Decisión:** 25 proyectos por página, orden por `nombre`. La búsqueda de texto usa una expresión regular escapada sobre `codigo` y `nombre` (como la búsqueda de usuarios de la 002). Los conteos de entregables de la página salen de dos consultas: definiciones activas y obligatorias (una vez por petición) y `entregables_proyecto` completos con `whereIn(proyecto_id)`.
- **Justificación:** con un portafolio académico (decenas de proyectos, como mucho miles) basta; evita N+1 consultas.
- **Alternativas descartadas:** índice de texto completo (no sirve para buscar por prefijo de código).

## Decisiones de /speckit-implement

### D-28. Confirmación del retroceso y del cierre con datos que escribe la persona
- **Contexto:** el retroceso pide un motivo y el cierre los datos de la aprobación, y los dos se confirman con `x-ui.confirmacion` (D-21; `docs/sistema-de-diseno.md`: las acciones difíciles de deshacer pasan por ella). El componente pinta su contenido (slot) fuera de su `<form>`, así que no puede llevar campos, y el diseño está congelado: no se cambia dentro de una spec.
- **Decisión:** dos pasos sobre las mismas rutas del contrato. El formulario (motivo, o aprobación en la fase de Cierre) se envía por `GET` con `revisar=1` a su propia página; esa petición valida con las mismas reglas que el `POST` y, si son válidos, muestra `x-ui.confirmacion` (foco en Cancelar, botón de peligro que repite la acción), cuyo `action` lleva los datos revisados en la cadena de consulta. El `POST` vuelve a autorizar y validar y aplica el cambio. Si la revisión no es válida, vuelve al formulario con los errores en línea y lo escrito. El paso normal de fase (que no es el cierre) se envía directamente por `POST`.
- **Justificación:** usa el componente tal como está, funciona sin JavaScript y no guarda estado en la sesión. Los datos que viajan en la URL (nombre y rol de quien aprobó, comentario o motivo) no son sensibles y además quedan en la bitácora. La protección contra cambios simultáneos sigue siendo la fase esperada (D-10).
- **Ubicación:** las cuatro páginas son del flujo de fases, no del CRUD del proyecto, y van en `resources/views/portafolio/fases/` (`avanzar`, `confirmar-cierre`, `retroceder` y `confirmar-retroceso`), junto a `FaseController`; sustituyen a las `proyectos/{avanzar,retroceder}.blade.php` que preveía el plan.
- **Alternativas descartadas:** confirmación sin `x-ui.confirmacion` (incumple el sistema de diseño en una acción irreversible); guardar los datos pendientes en la sesión (estado de servidor y más rutas para lo mismo); cambiar el componente para que admita campos (cambio del sistema de diseño en un PR propio: se propone como mejora fuera de la spec, con el responsable del sistema de diseño).

### D-29. Entregables manuales: una página por acción y casillas de dominios sin componente
- **Contexto:** completar o reabrir un entregable manual pide un comentario o un motivo (FR-015). Un formulario por fila dentro de la tabla del detalle repetiría el campo `comentario` (mismo id y mismo error en todas las filas). Además, los dominios de desempeño son una elección múltiple (al menos uno de ocho) y el sistema de diseño no tiene grupo de casillas: `x-formulario.opciones` son radios y `x-formulario.seleccion` no admite varios valores.
- **Decisión:** (1) El detalle enlaza "Marcar como completo" o "Reabrir" en cada entregable manual; cada acción tiene su página (`GET /proyectos/{proyecto}/entregables/{clave}/completar` y `…/reabrir`, nombres `proyectos.entregables.completar.formulario` y `proyectos.entregables.reabrir.formulario`) con el campo y el indicador del ciclo de vida, y envía al `POST` del contrato. Si la acción no es posible (automático, desactivado, ya completo…), la página redirige al detalle con el error en `entregable`. (2) Las casillas de los dominios van en el parcial `resources/views/portafolio/entregables/_dominios.blade.php`, que reproduce el marcado y las clases de tokens de `x-formulario.opciones` (fieldset con leyenda, ayuda, error en línea, `id="campo-dominios"` para el resumen de errores), sin colores ni estilos propios.
- **Justificación:** errores en línea sin ambigüedad y foco predecible, sin JavaScript; el diseño está congelado y un componente nuevo va en un PR propio del sistema de diseño.
- **Alternativas descartadas:** formularios en cada fila (ids y errores repetidos); `<select multiple>` (difícil de usar con teclado y en tableta); ocho preguntas Sí/No con radios (formulario largo).
- **Pendiente fuera de la spec:** proponer `x-formulario.casillas` en un PR `chore/sistema-de-diseno-casillas` y sustituir el parcial cuando se integre; se indica en el PR de la 003.

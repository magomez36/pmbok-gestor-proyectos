# Contrato: motor de fases y entregables

API pública del motor de fases para la 003 y **las specs 004 a 009** (FR-011 a FR-024; research D-01 a D-04, D-10 a D-13 y D-20). Cambiarla después de la 003 es un cambio de contrato: PR propio revisado por los responsables de las specs afectadas (`AGENTS.md`).

Espacio de nombres: `App\Services\Portafolio\Fases`.

## Enumeración `App\Models\Enums\Fase`

```php
enum Fase: string
{
    case Inicio = 'inicio';
    case Planificacion = 'planificacion';
    case Ejecucion = 'ejecucion';
    case SeguimientoControl = 'seguimiento_control';
    case Cierre = 'cierre';

    public function etiqueta(): string;     // 'Inicio', 'Planificación', 'Ejecución', 'Seguimiento y control', 'Cierre'
    public function numero(): int;          // 1..5
    public function siguiente(): ?self;     // null en Cierre
    public function anterior(): ?self;      // null en Inicio
    /** @return list<self> en orden */
    public static function enOrden(): array;
}
```

`DominioDesempeno` tiene los 8 dominios del PMBOK 7 con `etiqueta()`: `interesados`, `equipo`, `enfoque_ciclo_vida`, `planificacion`, `trabajo_proyecto`, `entrega`, `medicion`, `incertidumbre`.

## `EntregablesDeFase`: lo que usan las specs 004 a 009

```php
/**
 * Marca como completo un entregable AUTOMÁTICO del catálogo. Idempotente: si ya estaba completo,
 * actualiza comentario y referencia sin registrar de nuevo en la bitácora.
 * No abre transacción: llámalo dentro de la tuya, junto con el cambio que lo cumple.
 *
 * @throws LogicException si la clave no existe, no es automática o el proyecto está cerrado.
 */
public function completar(
    Proyecto $proyecto,
    string $clave,                          // p. ej. 'inicio.acta_constitucion'
    string $comentario,                     // en español, visible en el detalle del proyecto
    ?ReferenciaEntregable $referencia = null,
): EntregableProyecto;

/**
 * Vuelve a pendiente un entregable AUTOMÁTICO (su regla dejó de cumplirse). Idempotente.
 * No abre transacción.
 */
public function reabrir(Proyecto $proyecto, string $clave, string $motivo): EntregableProyecto;

/** Manual: los usa la 003 (gerente asignado). Abren su propia transacción. Errores como ValidationException en 'entregable'. */
public function completarManual(Proyecto $proyecto, string $clave, string $comentario): EntregableProyecto;
public function reabrirManual(Proyecto $proyecto, string $clave, string $motivo): EntregableProyecto;
```

- `ReferenciaEntregable` (objeto de valor inmutable): `new ReferenciaEntregable(string $tipo, string $id, string $descripcion)`; p. ej. `new ReferenciaEntregable('Acta de constitución', $acta->id, 'Aprobada por Rosa Vega')`.
- El actor (`completado_por`) es el usuario autenticado; en consola (seeders), "Sistema".
- Cada cambio real registra `portafolio.entregable.completado` o `portafolio.entregable.reabierto` en la bitácora, con `proyectoId`.
- Se puede completar un entregable de cualquier fase (no solo de la actual): solo cuentan para avanzar los de la fase actual.

### Ejemplo: la spec 004 al aprobar el acta

```php
DB::connection('mongodb')->transaction(function () use ($acta, $datos) {
    $acta->update(['estado' => EstadoActa::Aprobada, 'aprobacion' => $datos]);
    $this->auditoria->registrar('inicio.acta.aprobada', 'Aprobación del acta', /* … */, proyectoId: $acta->proyecto_id);

    $this->entregables->completar(
        $acta->proyecto,
        'inicio.acta_constitucion',
        'Acta aprobada por el sponsor.',
        new ReferenciaEntregable('Acta de constitución', $acta->id, $acta->patrocinador['nombre']),
    );
});
```

Y al registrar o borrar interesados, la 004 llama a `completar(…, 'inicio.registro_interesados', …)` cuando hay al menos uno y a `reabrir(…)` cuando ya no queda ninguno.

### Claves del catálogo inicial por spec

| Spec | Claves que completa o reabre |
|---|---|
| 004 | `inicio.acta_constitucion`, `inicio.registro_interesados` |
| 006 | `planificacion.enfoque_desarrollo`, `planificacion.alcance`, `planificacion.cronograma`, `planificacion.presupuesto`, `planificacion.matriz_raci`, `planificacion.registro_riesgos`, `planificacion.plan_comunicaciones`, `planificacion.criterios_calidad`, `planificacion.lineas_base` |
| 007 | `ejecucion.tareas`, `ejecucion.registro_trabajo`, `ejecucion.registro_incidentes`, `ejecucion.entregas_cliente` |
| 008 | `control.valor_ganado`, `control.control_cambios`, `control.seguimiento_riesgos`, `control.lecciones_en_curso` |
| 009 | `cierre.aceptacion_entregables`, `cierre.informe_final`, `cierre.lecciones_aprendidas` |

Nombres, dominios y obligatoriedad en [data-model.md](../data-model.md#colección-definiciones_entregables-modelo-definicionentregable). Si una spec necesita otra clave, la añade en un PR de contrato con una migración de datos (`CatalogoInicial` + migración nueva).

## `MotorFases`: lo que usa la 003 (y consultan las demás)

```php
/** Estado de la fase actual: entregables, faltantes y acciones posibles. Solo lectura. */
public function estado(Proyecto $proyecto): EstadoFase;

/** Pasos para x-ui.progreso-fases (5 fases, estado y detalle de la actual). Solo lectura. */
public function pasosDelIndicador(Proyecto $proyecto): array; // list<array{etiqueta: string, estado: 'completado'|'actual'|'pendiente', detalle?: string}>

/** Pasa a la fase siguiente (o cierra el proyecto si está en Cierre). Gerente asignado. */
public function avanzar(Proyecto $proyecto, Fase $faseEsperada, AprobacionFase $aprobacion): Proyecto;

/** Vuelve a la fase inmediatamente anterior. Gerente asignado. */
public function retroceder(Proyecto $proyecto, Fase $faseEsperada, string $motivo): Proyecto;
```

`AprobacionFase` (objeto de valor, `App\Services\Portafolio\Fases`): `CarbonImmutable $fecha` (día de la aprobación, no posterior a hoy), `string $nombre` y `string $rol` de quien aprobó (≤ 150; por ejemplo, "Rosa Vega" y "Sponsor"), `string $comentario` (≤ 1000).

- La **autorización** la hace la Policy antes de llamar (`cambiarFase`: solo el gerente asignado; el Superadmin, solo lectura); el motor comprueba solo las **reglas del ciclo de vida** y lanza `ValidationException` en el campo `fase` con el mensaje de [rutas-http.md](rutas-http.md#paso-de-fase).
- Cada operación es **una transacción** con su entrada de auditoría (`portafolio.fase.*`, `portafolio.proyecto.cerrado`); 3 intentos ante conflictos transitorios.
- `avanzar` y `retroceder` son **actualizaciones condicionales** sobre `fase = $faseEsperada` y `estado = en_curso` (la fase esperada la envía el formulario): si otro cambio llegó antes (otra pestaña, doble envío), lanzan "La fase del proyecto cambió mientras tanto. Revisa la situación actual antes de volver a intentarlo." (FR-022). Los entregables obligatorios se comprueban dentro de la transacción.
- No hay ninguna operación para saltar fases ni para cambiar `fase` directamente (FR-019). **Ninguna spec escribe `fase`, `estado`, `fase_iniciada_en`, `cerrado_en` ni `transiciones` del proyecto**: solo el motor.

### `EstadoFase` (objeto de valor de solo lectura)

```php
public Fase $fase;
/** @var list<EntregableEnFase> entregables activos de la fase, en orden */
public array $entregables;
/** @var list<EntregableEnFase> obligatorios pendientes */
public array $faltantes;
public bool $puedeAvanzar;            // en curso y sin faltantes
public bool $puedeRetroceder;         // en curso y no es Inicio
public string $resumen;               // "Faltan 2 entregables obligatorios: …" | "Lista para pasar a Planificación" | "Lista para cerrar el proyecto" | "Proyecto en pausa" | "Proyecto cerrado"
```

`EntregableEnFase`: `DefinicionEntregable $definicion`, `?EntregableProyecto $registro`, `bool $completado`.

`puede*` describe el ciclo de vida, no los permisos: la vista combina ambos (`@can('cambiarFase', $proyecto)` y `$estado->puedeAvanzar`).

## Indicador de progreso

Toda pantalla de un proyecto, de cualquier spec, incluye:

```blade
@section('progreso-ciclo')
    @include('portafolio.partes.progreso-ciclo', ['proyecto' => $proyecto])
@endsection
```

La vista parcial resuelve `MotorFases` con `@inject` y pinta `x-ui.progreso-fases` con `pasosDelIndicador()`: fases anteriores "completada", la actual con `aria-current="step"` y el `resumen` como detalle, las siguientes "pendiente"; con el proyecto cerrado, las cinco completadas. Cada paso enlaza al detalle del proyecto (`proyectos.show`).

## Acciones en la pantalla

| Quién | Condición | Acción visible |
|---|---|---|
| Gerente asignado | `puedeAvanzar` | Enlace "Pasar a {fase siguiente}" (o "Cerrar el proyecto") a la página del paso, con los datos de la aprobación |
| Gerente asignado | Hay faltantes | Alerta con la lista de lo que falta; sin enlace para avanzar |
| Gerente asignado | `puedeRetroceder` | Enlace "Volver a {fase anterior}" a la página de confirmación |
| Superadmin | Cualquiera | Solo lectura: ve la fase, lo que falta y el historial, sin acciones de fase |
| Todos | En pausa / cerrado | Alerta informativa; sin acciones de fase |

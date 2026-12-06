# Contrato: servicio de auditoría

Interfaz pública de la bitácora para la 002 y **todas las specs siguientes** (FR-029, research D-12). Cambiarla después de la 002 es un cambio de contrato: va en un PR propio revisado por los responsables de las specs afectadas (AGENTS.md).

Espacio de nombres: `App\Services\Acceso\Auditoria`.

## `Auditoria` (servicio, resoluble por inyección)

```php
public function registrar(
    string $accion,                         // código <area>.<elemento>.<verbo>, p. ej. 'portafolio.proyecto.creado'
    string $descripcionAccion,              // texto en español, p. ej. 'Alta de proyecto'
    ?ElementoAuditado $elemento = null,     // sobre qué
    array $cambios = [],                    // list<Cambio>
    array $datos = [],                      // array<string, scalar|array|null>: contexto sin secretos
    ?string $proyectoId = null,             // proyecto al que pertenece la acción (specs 003+)
    ?string $correoIntentado = null,        // solo para acciones de visitantes (p. ej., inicio de sesión fallido)
): RegistroAuditoria;
```

**Garantías**

- Resuelve solo el **actor**: el usuario autenticado (instantánea de `_id`, nombre, correo y rol); si no hay sesión, "Visitante" con `correoIntentado`; en consola (seeders, comandos), "Sistema".
- Resuelve solo la **IP**, el **navegador** (recortado a 255) y **`ocurrido_en`** (UTC, `now()`).
- Protege los **campos sensibles**: claves de `cambios` o `datos` que contengan `password`, `contrasena`, `token` o `secret` → `"(valor protegido)"`.
- **Lanza la excepción** si no puede escribir.
- **No abre transacciones**: participa en la de quien lo llama. Para que un cambio y su entrada sean atómicos (FR-030, research D-14), quien llama envuelve los dos en `DB::connection('mongodb')->transaction(...)`. Si un efecto externo es parte de la acción (por ejemplo, el correo de alta), va al final de la transacción para que su fallo la deshaga (research D-30):

  ```php
  DB::connection('mongodb')->transaction(function () use ($usuario, $datos) {
      $usuario->update($datos);
      $this->auditoria->registrar('acceso.usuario.editado', 'Edición de datos de usuario',
          ElementoAuditado::deUsuario($usuario), Cambios::delModelo($usuario));
  });
  ```

- Las transacciones **no se anidan** (`laravel-mongodb` no lo admite): un Service que ya está dentro de una transacción no abre otra.
- No modifica ni borra entradas: no existe ningún método para ello. El modelo `RegistroAuditoria` lanza una excepción en `updating` y `deleting`, pero las operaciones masivas del query builder (`RegistroAuditoria::query()->update()` o `->delete()`) no disparan esos eventos: **ninguna spec las usa sobre la colección `auditoria`** (research D-30).

## `ElementoAuditado` (objeto de valor inmutable)

```php
new ElementoAuditado(string $tipo, string $id, string $descripcion);
ElementoAuditado::deUsuario(User $usuario);   // tipo 'Usuario', descripción "Nombre <correo>"
```

- `tipo`: legible y en singular ("Usuario", "Proyecto", "Acta de constitución"…). Las opciones del filtro "Tipo de elemento" salen de los valores registrados.
- `descripcion`: instantánea legible que siga teniendo sentido si el elemento cambia o se archiva.

## `Cambio` y `Cambios`

```php
new Cambio(string $campo, mixed $anterior, mixed $nuevo);

Cambios::entre(array $antes, array $despues, ?array $campos = null): array;   // list<Cambio> solo de los que cambian
Cambios::delModelo(Model $modelo): array;   // tras save(): getPrevious() frente a getChanges(), sin updated_at
```

- Los valores se normalizan para guardarse: enums → su `value`, fechas → ISO 8601 UTC, objetos → array.
- Si no hay diferencias, devuelve `[]` (quien llama puede decidir no registrar nada).

## Ejemplos de uso para otras specs

```php
// Spec 003: alta de un proyecto
$this->auditoria->registrar(
    'portafolio.proyecto.creado',
    'Alta de proyecto',
    new ElementoAuditado('Proyecto', $proyecto->id, $proyecto->nombre),
    Cambios::entre([], $proyecto->only(['nombre', 'gerente_id', 'fase'])),
    proyectoId: $proyecto->id,
);

// Spec 008: una solicitud de cambio aprobada actualiza la línea base
$this->auditoria->registrar(
    'control.linea_base.actualizada',
    'Nueva versión de la línea base',
    new ElementoAuditado('Línea base de costo', $lineaBase->id, "Versión {$lineaBase->version}"),
    Cambios::delModelo($lineaBase),
    ['solicitud_cambio_id' => $solicitud->id],
    proyectoId: $proyecto->id,
);
```

## Convenciones de códigos de acción

- Formato `<area>.<elemento>.<verbo_en_participio>` en minúsculas y `snake_case`; el área es la de la tabla "Propiedad de archivos" (`acceso`, `portafolio`, `inicio`, `planificacion`, `ejecucion`, `control`, `cierre`, `cmi`).
- Un código nunca cambia de significado. Las acciones de la 002 están en [data-model.md](../data-model.md#acciones-que-registra-la-002).

## `ConsultaAuditoria` (lectura, solo para el Superadmin en la 002)

```php
public function buscar(FiltrosAuditoria $filtros, int $porPagina = 25): LengthAwarePaginator; // de RegistroAuditoria
public function opcionesDeFiltro(): OpcionesFiltroAuditoria; // personas, acciones (código → descripción) y tipos
```

`FiltrosAuditoria`: `?string $persona` (id de usuario o `visitante`), `?string $accion`, `?string $tipo`, `?CarbonImmutable $desde`, `?CarbonImmutable $hasta` (en la zona de visualización, inclusive). Las specs futuras pueden añadir un filtro por `proyectoId` en un PR de contrato.

## Modelo `App\Models\RegistroAuditoria`

- Colección `auditoria`; campos e índices en [data-model.md](../data-model.md#colección-auditoria-modelo-appmodelsregistroauditoria).
- `save()` sobre una entrada existente y `delete()` lanzan `LogicException` (inmutable, research D-13).
- Policy `RegistroAuditoriaPolicy`: `viewAny`/`view` solo Superadmin activo; `update`/`delete` siempre denegadas.

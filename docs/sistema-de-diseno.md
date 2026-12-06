# Sistema de diseño

Guía de uso de los tokens y componentes con los que se construyen **todas** las pantallas de la aplicación (`prompt.md` §5: sistema de diseño consistente, WCAG 2.2 AA, responsive en escritorio y tableta e interfaz en español). Sirve para las personas y para cualquier agente de IA: si una pantalla necesita algo, primero se busca aquí.

- **Catálogo vivo:** `/sistema-de-diseno` (con sesión iniciada), con cada componente y sus estados: errores, vacío, paginación, diálogo de confirmación y progreso de fases.
- **Código:** tokens en [`resources/css/app.css`](../resources/css/app.css), componentes en [`resources/views/components/`](../resources/views/components/) (`formulario/` y `ui/`) y layout en [`resources/views/layouts/app.blade.php`](../resources/views/layouts/app.blade.php).
- **Reglas obligatorias:** en [`AGENTS.md`](../AGENTS.md) → "Sistema de diseño".

## Índice

1. [Reglas en una línea](#reglas-en-una-línea)
2. [Tokens](#tokens): color, tipografía, espaciado, anchos, radios y sombras
3. [Estructura de una pantalla](#estructura-de-una-pantalla) y [layout](#layout)
4. Formularios: [botón](#botón), [formulario y acciones](#formulario-y-acciones), [campo](#campo), [selección](#selección), [opciones](#opciones), [fecha](#fecha), [área de texto](#área-de-texto), [resumen de errores](#resumen-de-errores), [error en línea](#error-en-línea)
5. Contenido: [encabezado de página](#encabezado-de-página), [migas de pan](#migas-de-pan), [tarjeta](#tarjeta), [datos](#datos), [indicadores](#indicadores), [enlace](#enlace)
6. Listados: [barra de filtros](#barra-de-filtros), [tabla](#tabla), [estado vacío](#estado-vacío), [paginación](#paginación)
7. Estados: [alerta](#alerta), [insignia](#insignia), [semáforo](#semáforo)
8. [Confirmación de acciones destructivas](#confirmación-de-acciones-destructivas)
9. [Progreso de fases](#progreso-de-fases)
10. [Check del CI](#check-del-ci)
11. [Cómo verificar la accesibilidad](#cómo-verificar-la-accesibilidad)
12. [Cambiar o añadir un componente](#cambiar-o-añadir-un-componente)

## Reglas en una línea

- Construye las pantallas **solo** con los componentes `x-formulario.*` y `x-ui.*` y las clases de los tokens.
- **Nunca** escribas colores: ni `#1d4ed8`, ni `rgb()`, ni `bg-blue-700`, ni `text-white`. Usa `bg-primario`, `text-error`, `text-texto-invertido`… La paleta por defecto de Tailwind **no existe** en este proyecto (`--color-*: initial`) y el CI falla si aparece en una vista.
- No añadas CSS propio en una vista (`<style>`, `style="…"` con colores). Si falta algo, se propone un componente o un token en un PR propio.
- Un solo `<h1>` por página: el de `x-ui.encabezado-pagina`.
- Todo control tiene una etiqueta visible; todo error se muestra en línea, junto al campo, y en el resumen del principio.
- El estado nunca se expresa solo con color: siempre hay texto, forma o icono.
- Las acciones destructivas siempre pasan por `x-ui.confirmacion`.

## Tokens

### Color

Nombres semánticos: dicen **para qué** sirve el color, no cuál es. Cada token genera las utilidades de Tailwind habituales: `bg-…`, `text-…`, `border-…`, `outline-…`, `ring-…`, `fill-…`, `stroke-…`, `accent-…`.

| Token | Valor | Para qué | Contraste comprobado |
|---|---|---|---|
| `fondo` | `#f8fafc` | Fondo de la página | — |
| `superficie` | `#ffffff` | Tarjetas, tablas, campos, diálogos | — |
| `superficie-alterna` | `#f1f5f9` | Cabecera de tabla, zonas secundarias | — |
| `borde` | `#cbd5e1` | Separadores y bordes decorativos (no delimitan controles) | — |
| `borde-control` | `#64748b` | Borde de campos y botones secundarios | 4,76:1 sobre superficie (≥ 3:1) |
| `texto` | `#0f172a` | Texto principal | 17:1 sobre fondo |
| `texto-secundario` | `#334155` | Ayudas, descripciones, metadatos | 9,9:1 sobre fondo |
| `texto-invertido` | `#ffffff` | Texto sobre `primario` y `error` | 6,7:1 y 6,5:1 |
| `primario` | `#1d4ed8` | Botón primario, elemento activo | 6,7:1 con texto-invertido |
| `primario-hover` | `#1e40af` | Botón primario al pasar el ratón | 8,7:1 |
| `primario-suave` | `#eff6ff` | Fondo de lo seleccionado | `primario` encima: 6,2:1 |
| `enlace` | `#1e40af` | Enlaces | 8,7:1 sobre superficie |
| `foco` | `#1d4ed8` | Anillo de foco | 6,7:1 sobre superficie (≥ 3:1) |
| `exito` / `exito-suave` | `#166534` / `#f0fdf4` | Correcto, activo | 6,8:1 |
| `advertencia` / `advertencia-suave` | `#92400e` / `#fffbeb` | Atención | 6,8:1 |
| `error` / `error-suave` / `error-hover` | `#b91c1c` / `#fef2f2` / `#991b1b` | Error, peligro, botón de peligro | 5,9:1; 6,5:1 con texto-invertido |
| `informacion` / `informacion-suave` | `#075985` / `#f0f9ff` | Información | 7,1:1 |
| `semaforo-verde` · `-suave` · `-texto` | `#15803d` · `#dcfce7` · `#14532d` | CMI: dentro del plan | relleno 5,0:1; texto 8,3:1 |
| `semaforo-amarillo` · `-suave` · `-texto` | `#a16207` · `#fef9c3` · `#713f12` | CMI: en riesgo | relleno 4,9:1; texto 8,1:1 |
| `semaforo-rojo` · `-suave` · `-texto` | `#b91c1c` · `#fee2e2` · `#7f1d1d` | CMI: fuera del plan | relleno 6,5:1; texto 8,2:1 |

Cómo se combinan:

- **Semánticos:** el color fuerte (`text-error`, `border-error`) para texto, borde e icono; el suave (`bg-error-suave`) de fondo. El texto fuerte cumple 4,5:1 sobre su fondo suave.
- **Semáforo:** el relleno (`bg-semaforo-verde`, `fill-semaforo-verde` en un gráfico) cumple 3:1 sobre `superficie`, que es lo que exige WCAG 1.4.11 a los elementos gráficos. Para texto sobre el fondo suave usa `text-semaforo-verde-texto`. En la interfaz normal usa el componente [`x-ui.semaforo`](#semáforo).
- **Gráficos de los CMI (specs 005 y 010):** las series usan `primario`, los semáforos y `texto-secundario`. Si hacen falta más colores para series, se proponen como tokens en un PR propio con su contraste comprobado. Las librerías de gráficos leen los tokens con `getComputedStyle(document.documentElement).getPropertyValue('--color-primario')`.

### Tipografía

Fuentes del sistema operativo (sin descargas). Escala semántica en `rem`, así que respeta el tamaño de letra que elige la persona:

| Clase | Tamaño | Uso |
|---|---|---|
| `text-titulo-pagina` | 1,75 rem | El `<h1>` (lo pone `x-ui.encabezado-pagina`) |
| `text-titulo-seccion` | 1,25 rem | `<h2>` de una sección |
| `text-titulo-tarjeta` | 1,125 rem | Título de tarjeta o de estado vacío |
| `text-cuerpo` | 1 rem | Texto normal (es el del `<body>`) |
| `text-pequeno` | 0,875 rem | Ayudas, tablas, metadatos |
| `text-cifra` | 2 rem | Cifras de un indicador o KPI |

Pesos: `font-bold` para el `<h1>`, `font-semibold` para títulos y `font-medium` para etiquetas. `font-mono` para códigos técnicos.

```blade
<section aria-labelledby="titulo-riesgos" class="flex flex-col gap-3">
    <h2 id="titulo-riesgos" class="text-titulo-seccion font-semibold text-texto">Riesgos</h2>
    …
</section>
```

### Espaciado, anchos, radios y sombras

| Tipo | Clases | Uso |
|---|---|---|
| Espaciado | `gap-campo` (1,25 rem), `gap-bloque` (1,5 rem), `gap-seccion` (2,5 rem); también `mt-`, `p-`, etc. | Entre campos, entre bloques y entre secciones. La escala numérica (`gap-2`, `p-4`) sigue disponible para los detalles. |
| Anchos máximos | `max-w-contenido` (80 rem), `max-w-lectura` (45 rem), `max-w-formulario` (36 rem), `max-w-acceso` (28 rem) | Página, textos largos, formularios de una columna, pantallas de acceso. |
| Radios | `rounded-control`, `rounded-tarjeta`, `rounded-insignia` | Botones y campos; tarjetas, tablas y alertas; insignias. Los radios por defecto de Tailwind (`rounded-md`…) no existen. |
| Sombras | `shadow-tarjeta`, `shadow-dialogo` | Tarjetas y tablas; diálogos. Las sombras por defecto no existen. |

## Estructura de una pantalla

El `<main>` del layout apila los bloques con `gap-bloque`: no hace falta poner márgenes entre el encabezado, los filtros y la tabla.

```blade
{{-- Lista de riesgos de un proyecto (spec 006). --}}
@extends('layouts.app')

@section('titulo', 'Riesgos')

@section('progreso-ciclo')
    <x-ui.progreso-fases :pasos="$fases" />
@endsection

@section('contenido')
    <x-ui.encabezado-pagina titulo="Riesgos" descripcion="Registro de riesgos del proyecto."
        :migas="[['Portafolio', route('portafolio.index')], [$proyecto->nombre, route('proyectos.show', $proyecto)], ['Riesgos']]">
        <x-slot:acciones>
            <x-formulario.boton :href="route('riesgos.create', $proyecto)">Nuevo riesgo</x-formulario.boton>
        </x-slot:acciones>
    </x-ui.encabezado-pagina>

    <x-formulario.resumen-errores />

    <x-ui.barra-filtros …> … </x-ui.barra-filtros>

    <x-ui.tabla …> … </x-ui.tabla>

    <x-ui.paginacion :paginador="$riesgos" />
@endsection
```

## Layout

`layouts/app.blade.php` pinta:

- Cabecera con el nombre de la aplicación, la persona con sesión y su **rol**, y el botón "Cerrar sesión".
- Menú principal (`<nav aria-label="Principal">`): el enlace activo lleva `aria-current="page"`, negrita y una barra inferior. El menú se reparte en varias líneas si no cabe (tableta).
- Hueco del **indicador de progreso del ciclo de vida** (`@section('progreso-ciclo')`), debajo de la cabecera y solo si la vista lo rellena (spec 003).
- Contenido con ancho máximo `max-w-contenido` y la zona de avisos de sesión (`session('status')`), que se anuncia a los lectores de pantalla sin mover el foco.
- Enlace "Saltar al contenido", visible al recibir el foco.

Cada spec añade sus enlaces al menú, con su `@can`, desde cualquier vista que use el layout (normalmente un parcial que incluye en sus pantallas):

```blade
@push('menu')
    @can('viewAny', App\Models\Proyecto::class)
        <li><x-ui.menu-enlace :href="route('portafolio.index')" :activo="request()->routeIs('portafolio.*', 'proyectos.*')">Portafolio</x-ui.menu-enlace></li>
    @endcan
@endpush
```

> Los enlaces fijos del menú (Inicio, Usuarios, Bitácora) están en el layout. Para añadir uno permanente al layout, acuérdalo con su responsable (fila 002 de `AGENTS.md`).

## Formularios

Patrón completo (alta de un recurso):

```blade
<x-ui.encabezado-pagina titulo="Nuevo riesgo" id="titulo-formulario" :migas="[…]" />

<x-formulario.resumen-errores />

<x-ui.tarjeta class="max-w-formulario">
    <x-formulario.formulario :action="route('riesgos.store', $proyecto)" titulo="titulo-formulario">
        <x-formulario.campo name="nombre" label="Nombre del riesgo" maxlength="120" requerido />
        <x-formulario.opciones name="prioridad" legend="Prioridad" requerido :opciones="$prioridades" />
        <x-formulario.seleccion name="categoria" label="Categoría" vacia="Elige una categoría" :opciones="$categorias" requerido />
        <x-formulario.fecha name="fecha_limite" label="Fecha límite" requerido />
        <x-formulario.area-texto name="descripcion" label="Descripción" maxlength="2000" />
        <x-formulario.acciones>
            <x-formulario.boton>Guardar el riesgo</x-formulario.boton>
            <x-ui.enlace :href="route('riesgos.index', $proyecto)">Cancelar</x-ui.enlace>
        </x-formulario.acciones>
    </x-formulario.formulario>
</x-ui.tarjeta>
```

Todos los controles comparten el mismo contrato:

- `name`: nombre del campo; el `id` es `campo-{name}` (el resumen de errores enlaza a ese id). Cámbialo con `id` solo si hay dos formularios con el mismo campo en la página.
- `label` (o `legend` en las opciones): la etiqueta visible, **separada** del campo y encima de él.
- `ayuda`: texto persistente bajo la etiqueta, enlazado con `aria-describedby`. Úsalo para formatos y límites ("Al menos 8 caracteres"), nunca un `placeholder`.
- `requerido`: pone `required`, un asterisco decorativo y "(obligatorio)" para lectores de pantalla.
- `value`: valor inicial; si hubo un error de validación se muestra el que escribió la persona (`old()`). Las contraseñas nunca se devuelven.
- El error de validación de `$errors` aparece en línea, con `aria-invalid="true"` y enlazado con `aria-describedby`. No hay que hacer nada más.
- Cualquier otro atributo (`autocomplete`, `maxlength`, `min`, `inputmode`, `enterkeyhint`…) va directamente al control.

Los mensajes de validación salen de `lang/es/` (propiedad de la 002). Pon nombres legibles a los campos con `attributes()` en el Form Request.

### Botón

`x-formulario.boton` · variantes `primario` (por defecto, una por pantalla), `secundario` y `peligro`. Área de pulsación de 44 px y foco visible.

```blade
<x-formulario.boton>Guardar cambios</x-formulario.boton>                          {{-- submit --}}
<x-formulario.boton variante="secundario" type="button">Vista previa</x-formulario.boton>
<x-formulario.boton variante="peligro">Sí, eliminar el riesgo</x-formulario.boton>
<x-formulario.boton :href="route('riesgos.create', $proyecto)">Nuevo riesgo</x-formulario.boton>   {{-- <a> con aspecto de botón --}}
```

- Con `href` se pinta un enlace: úsalo para **navegar**; para enviar datos, siempre un botón dentro de un formulario.
- Texto con verbo y objeto ("Guardar el riesgo", no "Aceptar").
- No desactives el botón para impedir el envío: deja enviar y muestra los errores.

### Formulario y acciones

`x-formulario.formulario` pone `@csrf`, simula `PUT`/`PATCH`/`DELETE` con `metodo` y separa los campos con `gap-campo`. `titulo` es el id del encabezado que lo nombra (obligatorio si la página tiene varios formularios). `x-formulario.acciones` es la fila de botones del final: primero la acción principal, después Cancelar.

```blade
<x-formulario.formulario :action="route('riesgos.update', $riesgo)" metodo="PUT" titulo="titulo-datos">
    …
    <x-formulario.acciones>
        <x-formulario.boton>Guardar cambios</x-formulario.boton>
    </x-formulario.acciones>
</x-formulario.formulario>
```

Un formulario de un solo botón dentro de una tarjeta (por ejemplo "Reenviar el enlace") puede ser un `<form method="POST">` con `@csrf` y el botón.

### Campo

`x-formulario.campo` · texto, correo, contraseña, número, búsqueda… (`type`).

```blade
<x-formulario.campo name="email" type="email" label="Correo electrónico" autocomplete="username" requerido />
<x-formulario.campo name="presupuesto" label="Presupuesto (USD)" inputmode="decimal" ayuda="Usa coma para los decimales: 45000,50." />
```

Para importes y códigos no uses `type="number"` (quita los ceros iniciales y añade flechas): `inputmode="decimal"` o `inputmode="numeric"`.

### Selección

`x-formulario.seleccion` · lista desplegable para **6 opciones o más** o para filtros. `opciones`: `valor => etiqueta`. `vacia`: la primera opción sin valor ("Todos", "Elige una opción").

```blade
<x-formulario.seleccion name="gerente_id" label="Gerente" vacia="Elige un gerente" :opciones="$gerentes" :value="$proyecto?->gerente_id" requerido />
```

Acepta un enum respaldado como `value`. No envíes el formulario al cambiar la opción: siempre con un botón.

### Opciones

`x-formulario.opciones` · de **2 a 5 opciones exclusivas**, visibles como radios dentro de un `fieldset` con `legend`. `opciones`: `valor => [etiqueta, descripción]`.

```blade
<x-formulario.opciones name="enfoque" legend="Enfoque de desarrollo" requerido :opciones="[
    'predictivo' => ['Predictivo', 'Alcance y cronograma cerrados al planificar.'],
    'agil' => ['Ágil', 'Entregas cortas y alcance que evoluciona.'],
    'hibrido' => ['Híbrido', 'Combina ambos según el entregable.'],
]" />
```

### Fecha

`x-formulario.fecha` · selector nativo del navegador; envía `AAAA-MM-DD` y lo muestra en el formato local. Acepta un `Carbon` o un texto como `value`. `min` y `max` limitan el selector, pero la validación de verdad es la del Form Request.

```blade
<x-formulario.fecha name="inicio" label="Fecha de inicio" :value="$proyecto?->inicio" min="2026-01-01" requerido />
```

### Área de texto

`x-formulario.area-texto` · texto largo; se puede agrandar en vertical. `filas` (5 por defecto).

```blade
<x-formulario.area-texto name="justificacion" label="Justificación del cambio" maxlength="2000" filas="6"
    ayuda="Qué cambia, por qué y qué pasa si no se aprueba." requerido />
```

### Resumen de errores

`x-formulario.resumen-errores` · al principio del formulario (debajo del encabezado). Si hay errores, recibe el foco al cargar la página, los anuncia y enlaza cada uno con su campo. Sin errores no pinta nada.

```blade
<x-formulario.resumen-errores />
```

### Error en línea

Los controles ya muestran su error. `x-formulario.error` solo hace falta para un error que no pertenece a un control (por ejemplo, una acción de un botón):

```blade
<x-formulario.error id="campo-estado" :mensaje="$errors->first('estado')" />
```

Usa el id `campo-{clave}` para que el resumen de errores lo enlace. `x-formulario.etiqueta` es la etiqueta que usan los controles; no la necesitas salvo para un control nuevo (y entonces, mejor propón el componente).

## Contenido

### Encabezado de página

`x-ui.encabezado-pagina` · migas opcionales, el único `<h1>`, una descripción y las acciones de la página a la derecha. `id`: id del `<h1>`, para nombrar el formulario principal.

```blade
<x-ui.encabezado-pagina titulo="Usuarios" descripcion="Cuentas con acceso al sistema, su rol y su estado.">
    <x-slot:acciones>
        <x-formulario.boton :href="route('usuarios.create')">Nuevo usuario</x-formulario.boton>
    </x-slot:acciones>
</x-ui.encabezado-pagina>
```

### Migas de pan

`x-ui.migas` · `items`: lista de `[texto, url]`; el último es la página actual (si no tiene url, apunta a la actual). Normalmente se pasan con `:migas` al encabezado. Úsalas en cuanto la pantalla esté a más de un nivel del menú.

```blade
<x-ui.migas :items="[['Usuarios', route('usuarios.index')], [$usuario->name, route('usuarios.edit', $usuario)], ['Desactivar']]" />
```

### Tarjeta

`x-ui.tarjeta` · agrupa contenido sobre la superficie. Con `titulo` es una `<section>` con su encabezado (`nivel` 2 por defecto, `nivel="3"` dentro de otra sección); `id` fija el id del título. Slot `acciones`: el pie con los botones.

```blade
<x-ui.tarjeta titulo="Estado de la cuenta" id="titulo-estado">
    <p>La cuenta está <x-ui.insignia tipo="exito">activa</x-ui.insignia></p>
    <x-slot:acciones>
        <x-formulario.boton variante="peligro" :href="route('usuarios.desactivar.confirmar', $usuario)">Desactivar cuenta…</x-formulario.boton>
    </x-slot:acciones>
</x-ui.tarjeta>
```

### Datos

`x-ui.datos` · lista clave-valor (`<dl>`) para fichas y detalles: dos columnas en escritorio, una en pantallas estrechas.

```blade
<x-ui.datos>
    <dt>Gerente</dt>
    <dd>{{ $proyecto->gerente->name }}</dd>
    <dt>Presupuesto</dt>
    <dd>{{ Number::currency($proyecto->presupuesto, 'USD', 'es') }}</dd>
</x-ui.datos>
```

### Indicadores

`x-ui.indicadores` + `x-ui.indicador` · cifras destacadas de un panel o un CMI. El slot del indicador va bajo la cifra (un semáforo, una variación).

```blade
<x-ui.indicadores>
    <x-ui.indicador etiqueta="Índice de desempeño del costo (CPI)" valor="1,05">
        <x-ui.semaforo estado="verde">Dentro del presupuesto</x-ui.semaforo>
    </x-ui.indicador>
    <x-ui.indicador etiqueta="Proyectos activos" :valor="$activos" />
</x-ui.indicadores>
```

Las cifras se formatean en español (coma decimal): `Number::format($cpi, precision: 2, locale: 'es')`.

### Enlace

`x-ui.enlace` · enlace de texto, siempre subrayado (no depende solo del color). Para un enlace con aspecto de botón, `x-formulario.boton` con `href`.

```blade
<x-ui.enlace :href="route('password.request')">¿Olvidaste tu contraseña?</x-ui.enlace>
```

Si el texto se repite en una lista ("Editar", "Ver detalle"), complétalo para lectores de pantalla: `Editar<span class="sr-only"> a {{ $usuario->name }}</span>`.

## Listados

### Barra de filtros

`x-ui.barra-filtros` · formulario `GET` dentro de `<search>`. Los campos van en fila y bajan a la siguiente línea cuando no caben (en tableta quedan en dos columnas). Incluye el botón "Filtrar" y, si `activos` es verdadero, "Quitar filtros" (lleva a `limpiar`, por defecto `action`).

```blade
@php($hayFiltros = collect($filtros)->filter(fn ($valor) => filled($valor))->isNotEmpty())

<x-ui.barra-filtros :action="route('usuarios.index')" etiqueta="Filtrar usuarios" :activos="$hayFiltros">
    <x-formulario.campo name="buscar" type="search" label="Buscar por nombre o correo" :value="$filtros['buscar'] ?? ''" autocomplete="off" />
    <x-formulario.seleccion name="rol" label="Rol" vacia="Todos" :opciones="$roles" :value="$filtros['rol'] ?? null" />
    <x-formulario.fecha name="desde" label="Desde (fecha)" :value="$filtros['desde'] ?? null" />
</x-ui.barra-filtros>
```

El controlador pagina con `->withQueryString()` para conservar los filtros, y valida los filtros con un Form Request (los errores aparecen en línea).

### Tabla

`x-ui.tabla` · tabla de datos dentro de una región con nombre y enfocable: en pantallas estrechas se desplaza en horizontal, también con el teclado.

- `titulo`: el `<caption>` visible. Di cuántos hay, cómo están ordenados y si hay filtros.
- `id`: único en la página (el caption es `{id}-titulo`).
- Slot `cabecera`: los `<th scope="col">`. Una columna de acciones lleva el texto oculto: `<th scope="col"><span class="sr-only">Acciones</span></th>`.
- Cada fila empieza por `<th scope="row">` con lo que la identifica.
- `vacia` + slot `vacio`: el estado vacío que sustituye a la tabla.
- **No pongas clases a las celdas**: relleno, bordes, alineación y el área de pulsación de un enlace hijo directo de una celda los pone el componente.

```blade
<x-ui.tabla id="usuarios" :vacia="$usuarios->isEmpty()"
    :titulo="$usuarios->total().' usuarios'.($hayFiltros ? ' con los filtros aplicados' : '').', ordenados por nombre'">
    <x-slot:cabecera>
        <th scope="col">Nombre</th>
        <th scope="col">Estado</th>
        <th scope="col"><span class="sr-only">Acciones</span></th>
    </x-slot:cabecera>

    @foreach ($usuarios as $usuario)
        <tr>
            <th scope="row">{{ $usuario->name }}</th>
            <td><x-ui.insignia :tipo="$usuario->activo ? 'exito' : 'neutro'">{{ $usuario->activo ? 'Activo' : 'Desactivado' }}</x-ui.insignia></td>
            <td><x-ui.enlace :href="route('usuarios.edit', $usuario)">Editar<span class="sr-only"> a {{ $usuario->name }}</span></x-ui.enlace></td>
        </tr>
    @endforeach

    <x-slot:vacio>
        <x-ui.estado-vacio titulo="Todavía no hay usuarios.">…</x-ui.estado-vacio>
    </x-slot:vacio>
</x-ui.tabla>
```

### Estado vacío

`x-ui.estado-vacio` · explica **por qué** no hay nada y **qué hacer** (`prompt.md` §5). `titulo`: qué pasa; slot: el porqué o qué ocurrirá; slot `acciones`: el siguiente paso. Distingue "todavía no hay" de "no hay resultados con estos filtros".

```blade
@if ($hayFiltros)
    <x-ui.estado-vacio titulo="No hay riesgos que coincidan con los filtros.">
        Prueba con otra categoría o quita algún filtro.
        <x-slot:acciones><x-formulario.boton variante="secundario" :href="route('riesgos.index', $proyecto)">Quitar filtros</x-formulario.boton></x-slot:acciones>
    </x-ui.estado-vacio>
@else
    <x-ui.estado-vacio titulo="Todavía no hay riesgos registrados.">
        Identifica los riesgos del proyecto para planificar su respuesta.
        <x-slot:acciones><x-formulario.boton :href="route('riesgos.create', $proyecto)">Registrar el primer riesgo</x-formulario.boton></x-slot:acciones>
    </x-ui.estado-vacio>
@endif
```

### Paginación

`x-ui.paginacion` · recibe un `LengthAwarePaginator` (`->paginate()`). Muestra "Página X de Y · del A al B de N", Anterior/Siguiente, la primera, la última y las vecinas de la actual (`aria-current="page"`). No pinta nada si hay una sola página. **No uses `$paginador->links()`**: su vista usa la paleta por defecto de Tailwind.

```blade
<x-ui.paginacion :paginador="$usuarios" />
```

## Estados

### Alerta

`x-ui.alerta` · `tipo`: `exito`, `advertencia`, `error` o `informacion` (por defecto). `titulo` opcional. Lleva icono y un prefijo para lectores de pantalla ("Correcto:", "Atención:", "Error:", "Información:"). `anunciar="status"` para que se lea sin mover el foco al aparecer; `anunciar="alert"` solo para errores urgentes. Los avisos de sesión (`->with('status', …)`) ya los muestra y anuncia el layout.

```blade
<x-ui.alerta tipo="advertencia" titulo="Faltan entregables">Sube el acta de constitución para avanzar a Planificación.</x-ui.alerta>
```

### Insignia

`x-ui.insignia` · estado corto de un elemento ("Activo", "Borrador", "Aprobado"). `tipo`: `neutro` (por defecto), `primario`, `exito`, `advertencia`, `error`, `informacion`. El texto siempre dice el estado; el color solo lo refuerza.

```blade
<x-ui.insignia tipo="advertencia">Pendiente de aprobación</x-ui.insignia>
```

### Semáforo

`x-ui.semaforo` · el semáforo de los CMI (specs 005, 008 y 010). `estado`: `verde`, `amarillo` o `rojo` (otro valor lanza una excepción). Cada color tiene una forma distinta (● ▲ ■) y el lector de pantalla oye "Semáforo verde:" antes del texto; el slot explica el estado con la cifra.

```blade
<x-ui.semaforo :estado="$kpi->semaforo">SPI {{ Number::format($kpi->spi, precision: 2, locale: 'es') }} · {{ $kpi->explicacion }}</x-ui.semaforo>
```

En un gráfico, usa los tokens de relleno `semaforo-*` y acompaña el color con la forma o el texto del estado (leyenda o etiqueta de datos).

## Confirmación de acciones destructivas

`x-ui.confirmacion` · obligatorio antes de borrar, desactivar, rechazar, cerrar o cualquier acción difícil de deshacer (`prompt.md` §5). Explica las consecuencias (slot, normalmente una lista), pone el **foco en Cancelar** y confirma con el botón de peligro, cuyo texto repite la acción ("Sí, desactivar la cuenta").

Dos modos:

**Página** (sin `disparador`): la confirmación es una pantalla propia (ruta `GET` que muestra la confirmación y `POST`/`DELETE` que ejecuta). Funciona sin JavaScript en cualquier navegador. Úsalo para acciones graves o irreversibles. `cancelar`: la url de vuelta.

```blade
{{-- usuarios/confirmar-desactivacion.blade.php --}}
<x-ui.migas :items="[['Usuarios', route('usuarios.index')], [$usuario->name, route('usuarios.edit', $usuario)], ['Desactivar']]" />

<x-ui.confirmacion :titulo="'¿Desactivar a '.$usuario->name.'?'" :action="route('usuarios.desactivar', $usuario)"
    :cancelar="route('usuarios.edit', $usuario)" confirmar="Sí, desactivar la cuenta" id="desactivar">
    <ul>
        <li>No podrá iniciar sesión.</li>
        <li>Podrás reactivar la cuenta cuando quieras.</li>
    </ul>
</x-ui.confirmacion>
```

**Diálogo** (con `disparador`): un botón de peligro abre un `<dialog>` modal nativo (`command="show-modal"`). Esc cierra y el foco vuelve al botón. `id` debe ser único en la página.

```blade
<x-ui.confirmacion titulo="¿Eliminar el riesgo R-003?" :action="route('riesgos.destroy', $riesgo)" metodo="DELETE"
    confirmar="Sí, eliminar el riesgo" disparador="Eliminar…" id="eliminar-{{ $riesgo->id }}">
    <p>El riesgo y su plan de respuesta dejarán de aparecer en el registro.</p>
</x-ui.confirmacion>
```

El servidor vuelve a autorizar y valida la acción: la confirmación es una ayuda para la persona, no una medida de seguridad.

## Progreso de fases

`x-ui.progreso-fases` · indicador del ciclo de vida (`prompt.md` §5, "navegación guiada por fases"). Va en el hueco `@section('progreso-ciclo')` del layout; la spec 003 le pasa las fases reales del proyecto. `pasos`: lista de `['etiqueta', 'estado' => completado|actual|pendiente, 'url' => opcional, 'detalle' => opcional]`. `detalle` dice **qué falta para avanzar**.

```blade
@section('progreso-ciclo')
    <x-ui.progreso-fases :pasos="[
        ['etiqueta' => 'Inicio', 'estado' => 'completado', 'url' => route('proyectos.inicio', $proyecto)],
        ['etiqueta' => 'Planificación', 'estado' => 'actual', 'detalle' => 'Falta aprobar la línea base de costos'],
        ['etiqueta' => 'Ejecución', 'estado' => 'pendiente'],
        ['etiqueta' => 'Seguimiento y control', 'estado' => 'pendiente'],
        ['etiqueta' => 'Cierre', 'estado' => 'pendiente'],
    ]" />
@endsection
```

El paso actual lleva `aria-current="step"`; el estado se distingue por ✓, número, borde discontinuo y un texto oculto "(completada)", "(fase actual)", "(pendiente)".

## Check del CI

El job `calidad` ejecuta `composer estilos` (`php artisan calidad:verificar-estilos`), que **falla** si una vista Blade fuera de `resources/views/components/` escribe un color a mano:

| Detecta | Ejemplos | Usa en su lugar |
|---|---|---|
| Clases de la paleta por defecto de Tailwind, con cualquier variante u opacidad | `bg-blue-700`, `hover:text-white`, `border-x-slate-300/50` | `bg-primario`, `hover:text-texto-invertido`, `border-borde` |
| Colores hexadecimales en valores arbitrarios, estilos o atributos SVG | `bg-[#1d4ed8]`, `style="color: #fff"`, `fill="#000"` | `bg-primario`, `text-texto`, `fill-texto` |
| Funciones de color | `rgb(…)`, `hsl(…)`, `oklch(…)` | un token |
| Colores con nombre en declaraciones CSS | `style="background: white"`, `[color:red]` | un token |

No analiza los comentarios de Blade ni confunde los enlaces a fragmentos (`href="#campo-email"`) o las llamadas a métodos (`$estado->color()`). En local:

```bash
docker compose exec app composer estilos      # también forma parte de composer calidad
```

La salida dice `archivo:línea: motivo → fragmento`. Además, como la paleta por defecto se elimina en `app.css`, una clase como `bg-blue-700` no generaría ningún estilo aunque se colara en un componente.

## Cómo verificar la accesibilidad

Antes de pedir revisión de una pantalla nueva o cambiada (Definición de Terminado: "sin regresiones de accesibilidad"):

1. **axe DevTools** (extensión del navegador) en la pantalla, también con errores de validación y en su estado vacío: 0 problemas.
2. **Teclado**, sin ratón: `Tab` y `Mayús+Tab` recorren todo en orden lógico y el foco se ve siempre; los formularios se completan y envían con el teclado; los radios cambian con las flechas; Esc cierra el diálogo y el foco vuelve al botón que lo abrió.
3. **Tamaños**: escritorio (1440 px) y tableta (768 px) con las herramientas de desarrollo; nada se sale de la pantalla en horizontal (las tablas se desplazan dentro de su región).
4. **Zoom al 200 %** y tamaño de letra grande del navegador: el contenido se reordena sin cortarse.

## Cambiar o añadir un componente

- Un componente o token **nuevo o modificado** va en un **PR propio** (rama `chore/sistema-de-diseno-…`), no dentro de una spec, y lo revisa el responsable del sistema de diseño (Manuel).
- El PR incluye: el componente con su comentario de uso, tests en `tests/Feature/Diseno/ComponentesTest.php`, el ejemplo en el catálogo (`resources/views/diseno/catalogo.blade.php`), su sección en esta guía y, si es un color, el contraste comprobado.
- Mientras tanto, la spec que lo necesita usa los componentes existentes o deja la pantalla con lo más parecido y lo indica en su PR.

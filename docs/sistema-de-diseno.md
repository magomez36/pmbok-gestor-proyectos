# Sistema de diseño

Guía de uso de los tokens y componentes con los que se construyen **todas** las pantallas de la aplicación (`prompt.md` §5: sistema de diseño consistente, WCAG 2.2 AA, responsive en escritorio y tableta e interfaz en español). Sirve para las personas y para cualquier agente de IA: si una pantalla necesita algo, primero se busca aquí.

- **Catálogo vivo:** `/sistema-de-diseno` (con sesión iniciada), con cada componente y sus estados (errores, vacío, paginación, diálogo de confirmación y progreso de fases) **en modo claro y en modo oscuro a la vez**.
- **Código:** tokens en [`resources/css/app.css`](../resources/css/app.css), componentes en [`resources/views/components/`](../resources/views/components/) (`formulario/` y `ui/`) y layout en [`resources/views/layouts/app.blade.php`](../resources/views/layouts/app.blade.php).
- **Reglas obligatorias:** en [`AGENTS.md`](../AGENTS.md) → "Sistema de diseño".
- **El diseño visual está congelado** hasta la entrega ([detalle](#diseño-congelado)).

## Índice

1. [Reglas en una línea](#reglas-en-una-línea)
2. [Tokens](#tokens): color, tipografía, espaciado, anchos, radios y sombras
3. [Modo oscuro](#modo-oscuro), con la nota para los gráficos de los CMI, y [movimiento](#movimiento)
4. [Estructura de una pantalla](#estructura-de-una-pantalla), [layout](#layout) y [pantalla de inicio](#pantalla-de-inicio-bienvenida-y-accesos-rápidos)
5. Formularios: [botón](#botón), [formulario y acciones](#formulario-y-acciones), [campo](#campo), [selección](#selección), [opciones](#opciones), [fecha](#fecha), [área de texto](#área-de-texto), [resumen de errores](#resumen-de-errores), [error en línea](#error-en-línea)
6. Contenido: [encabezado de página](#encabezado-de-página), [migas de pan](#migas-de-pan), [tarjeta](#tarjeta), [datos](#datos), [indicadores](#indicadores), [fechas visibles](#fechas-visibles), [enlace](#enlace), [icono](#icono)
7. Listados: [barra de filtros](#barra-de-filtros), [tabla](#tabla), [estado vacío](#estado-vacío), [paginación](#paginación)
8. Estados: [alerta](#alerta), [insignia](#insignia), [semáforo](#semáforo)
9. [Confirmación de acciones destructivas](#confirmación-de-acciones-destructivas)
10. [Progreso de fases](#progreso-de-fases)
11. [Check del CI](#check-del-ci)
12. [Cómo verificar la accesibilidad](#cómo-verificar-la-accesibilidad)
13. [Diseño congelado](#diseño-congelado) y [cambiar o añadir un componente](#cambiar-o-añadir-un-componente)

## Reglas en una línea

- Construye las pantallas **solo** con los componentes `x-formulario.*` y `x-ui.*` y las clases de los tokens.
- **Nunca** escribas colores: ni `#1d4ed8`, ni `rgb()`, ni `bg-blue-700`, ni `text-white`. Usa `bg-primario`, `text-error`, `text-texto-invertido`… La paleta por defecto de Tailwind **no existe** en este proyecto (`--color-*: initial`) y el CI falla si aparece en una vista.
- No añadas CSS propio en una vista (`<style>`, `style="…"` con colores). Si falta algo, se propone un componente o un token en un PR propio.
- Un solo `<h1>` por página: el de `x-ui.encabezado-pagina` (en la pantalla de inicio, el de `x-ui.bienvenida`).
- **Modo oscuro sin hacer nada:** los tokens cambian solos. Nada de `dark:`, `prefers-color-scheme` ni colores distintos por modo en las vistas.
- **Fechas** siempre con `x-ui.fecha` (zona de presentación), nunca con `->timezone()->format()`.
- Todo control tiene una etiqueta visible; todo error se muestra en línea, junto al campo, y en el resumen del principio.
- El estado nunca se expresa solo con color: siempre hay texto, forma o icono.
- Las acciones destructivas siempre pasan por `x-ui.confirmacion`.
- **El aspecto no se toca:** el diseño visual está congelado; las vistas no añaden animaciones, degradados ni sombras propias.

## Tokens

### Color

Nombres semánticos: dicen **para qué** sirve el color, no cuál es. Cada token genera las utilidades de Tailwind habituales: `bg-…`, `text-…`, `border-…`, `outline-…`, `ring-…`, `fill-…`, `stroke-…`, `accent-…`. **Cada token tiene un valor claro y otro oscuro**: la misma clase (`bg-superficie`) pinta uno u otro según el [modo](#modo-oscuro).

| Token | Claro | Oscuro | Para qué | Contraste más bajo (claro · oscuro) |
|---|---|---|---|---|
| `fondo` | `#f8fafc` | `#0b1120` | Fondo de la página | — |
| `superficie` | `#ffffff` | `#151e2f` | Tarjetas, tablas, campos, diálogos | — |
| `superficie-alterna` | `#f1f5f9` | `#1e293b` | Cabecera de tabla, zonas secundarias | — |
| `borde` | `#cbd5e1` | `#334155` | Separadores y bordes decorativos (no delimitan controles) | — |
| `borde-control` | `#64748b` | `#8291a7` | Borde de campos y botones secundarios | 4,3:1 · 4,6:1 (mínimo 3:1) |
| `texto` | `#0f172a` | `#f1f5f9` | Texto principal | 16,3:1 · 13,4:1 |
| `texto-secundario` | `#334155` | `#cbd5e1` | Ayudas, descripciones, metadatos | 9,5:1 · 9,9:1 |
| `texto-invertido` | `#ffffff` | `#0b1120` | Texto sobre `primario` y `error` | 6,5:1 · 6,8:1 |
| `primario` | `#1d4ed8` | `#8ab4f8` | Botón primario, elemento activo | 6,1:1 · 6,8:1 |
| `primario-hover` | `#1e40af` | `#aecbfa` | Botón primario al pasar el ratón | con texto-invertido, ≥ 6,5:1 |
| `primario-suave` | `#eff6ff` | `#172a4d` | Fondo de lo seleccionado | — |
| `enlace` | `#1e40af` | `#93c5fd` | Enlaces | 8,0:1 · 7,9:1 |
| `foco` | `#1d4ed8` | `#93c5fd` | Anillo de foco | 6,1:1 · 8,1:1 (mínimo 3:1) |
| `exito` / `exito-suave` | `#166534` / `#f0fdf4` | `#4ade80` / `#0d2818` | Correcto, activo | 6,5:1 · 8,4:1 |
| `advertencia` / `advertencia-suave` | `#92400e` / `#fffbeb` | `#fbbf24` / `#2a1f08` | Atención | 6,5:1 · 8,8:1 |
| `error` / `error-suave` / `error-hover` | `#b91c1c` / `#fef2f2` / `#991b1b` | `#f87171` / `#2f1417` / `#fca5a5` | Error, peligro, botón de peligro | 5,9:1 · 5,3:1 |
| `informacion` / `informacion-suave` | `#075985` / `#f0f9ff` | `#38bdf8` / `#0b2638` | Información | 6,9:1 · 6,8:1 |
| `semaforo-verde` · `-suave` · `-texto` | `#15803d` · `#dcfce7` · `#14532d` | `#22c55e` · `#0f2e1c` · `#86efac` | CMI: dentro del plan | relleno 4,6:1, texto 8,3:1 · relleno 6,4:1, texto 10,5:1 |
| `semaforo-amarillo` · `-suave` · `-texto` | `#a16207` · `#fef9c3` · `#713f12` | `#eab308` · `#2e2506` · `#fde047` | CMI: en riesgo | relleno 4,5:1, texto 8,1:1 · relleno 7,6:1, texto 11,5:1 |
| `semaforo-rojo` · `-suave` · `-texto` | `#b91c1c` · `#fee2e2` · `#7f1d1d` | `#f87171` · `#3a1619` · `#fca5a5` | CMI: fuera del plan | relleno 5,3:1, texto 8,2:1 · relleno 5,3:1, texto 8,5:1 |

"Contraste más bajo" es el peor caso de cada token sobre los fondos donde se usa (`fondo`, `superficie`, `superficie-alterna` y su fondo suave). El test [`ModoOscuroTest`](../tests/Feature/Diseno/ModoOscuroTest.php) lee los valores de `app.css` y comprueba **61 parejas en cada modo** (texto ≥ 4,5:1; bordes de control, foco y rellenos de semáforo ≥ 3:1): un cambio de token que rompa AA hace fallar el CI.

Cómo se combinan:

- **Semánticos:** el color fuerte (`text-error`, `border-error`) para texto, borde e icono; el suave (`bg-error-suave`) de fondo. El texto fuerte cumple 4,5:1 sobre su fondo suave.
- **Semáforo:** el relleno (`bg-semaforo-verde`, `fill-semaforo-verde` en un gráfico) cumple 3:1 sobre las superficies, que es lo que exige WCAG 1.4.11 a los elementos gráficos. Para texto sobre el fondo suave usa `text-semaforo-verde-texto`. En la interfaz normal usa el componente [`x-ui.semaforo`](#semáforo).
- **Gráficos de los CMI (specs 005 y 010):** ver [Modo oscuro → gráficos](#gráficos-de-los-cmi-specs-005-y-010).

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
| Sombras | `shadow-tarjeta`, `shadow-dialogo`, `shadow-realce`, `shadow-halo` | Tarjetas y tablas; diálogos; realce de la tarjeta de un acceso rápido al pasar el ratón; halo suave alrededor del anillo de foco de botones y campos. Tienen valor claro y oscuro. Las sombras por defecto no existen. |
| Movimiento | `transicion-suave`; variables `--duracion-pulsado` (60 ms), `--duracion-base` (180 ms), `--duracion-aparicion` (240 ms), `--duracion-tema` (300 ms) y `--ease-salida` | Solo dentro de los componentes ([movimiento](#movimiento)). |

## Modo oscuro

**Las specs no hacen nada especial para el modo oscuro: basta con usar los tokens.** Cada token tiene un valor claro y otro oscuro (`light-dark()` en `app.css`), así que `bg-superficie text-texto` ya se ve bien en los dos modos. No uses la variante `dark:` de Tailwind, `@media (prefers-color-scheme)` ni colores distintos por modo en una vista.

Cómo funciona (Modern Web Guidance, "dark-mode" y "dark-mode-toggle"):

- **Por defecto sigue al sistema operativo.** `<meta name="color-scheme" content="light dark">` y `color-scheme: light dark` en `:root`; los controles nativos (selector de fecha, barras de desplazamiento, casillas) también cambian.
- **Botón de tema en el encabezado** (`x-ui.boton-tema`, en el extremo derecho; lo pinta el layout también sin sesión):
  - **Sin elección guardada** sigue al sistema operativo, también en vivo si la persona cambia el tema de Windows o macOS.
  - **Al pulsarlo** alterna entre claro y oscuro y guarda la elección en `localStorage` (`esquema-color`). Si la elección coincide con el tema del sistema, la borra y la página vuelve a seguir al sistema. Una elección guardada no se borra porque el sistema cambie después (por ejemplo, el cambio automático de día a noche).
  - **El icono muestra la acción:** una **luna** en modo claro ("Activar modo oscuro") y un **sol** en modo oscuro ("Activar modo claro"). Esa acción va en el `aria-label` y en el `title`, que se actualizan al pulsar, al cambiar el sistema o si otra pestaña cambia el tema.
  - **Foco visible** con el anillo `foco` en los dos modos. Mide 44 × 44 px.
  - **El icono lo elige el CSS** (`app.css` → "Botón de tema") a partir del `<meta>` y de `prefers-color-scheme`, así que es el correcto desde el primer pintado, sin esperar al JavaScript. Dentro de un panel con `data-modo` muestra el de ese modo (así aparece en el catálogo).
- **Sin parpadeo:** el parcial `layouts/partes/esquema-color` (en el `<head>` del layout y de la página 500, antes del CSS) aplica la elección guardada antes de pintar. Sin JavaScript el botón no aparece y la página sigue al sistema operativo.
- **Navegadores antiguos:** Tailwind compila `light-dark()` con Lightning CSS en variables que funcionan aunque el navegador no lo soporte (siguen `prefers-color-scheme` y el botón de tema).
- **Cambio de tema en círculo** (View Transitions): al pulsar el botón, el modo nuevo se abre en un círculo que sale del botón y tarda 300 ms. Con movimiento reducido es un fundido simple de 200 ms; en un navegador sin View Transitions el cambio es inmediato y sin errores. La transición no bloquea la página: si la persona hace clic mientras dura, la transición termina en el acto y el clic llega a su destino.
- **Un trozo de página en un modo fijo:** `data-modo="claro"` o `data-modo="oscuro"` en un contenedor (lo usa el catálogo para enseñar los dos modos). No lo necesitan las pantallas normales.

### Gráficos de los CMI (specs 005 y 010)

**Las gráficas toman sus colores de los tokens, nunca de valores escritos en el código**: así cumplen el contraste comprobado y cambian con el modo.

- Series: `primario`, `texto-secundario` y los semáforos (`semaforo-verde`, `semaforo-amarillo`, `semaforo-rojo`); ejes, rejilla y etiquetas: `borde`, `texto-secundario` y `texto`; fondo: `superficie`. Si hacen falta más colores para series, se proponen como tokens en un PR propio con su contraste en los dos modos.
- En JavaScript, `colorDeToken()` de [`resources/js/tema.js`](../resources/js/tema.js) devuelve el color ya resuelto para el modo activo (`rgb(…)`, válido para cualquier librería). No leas `--color-…` con `getPropertyValue()`: devuelve la expresión sin resolver.
- Repinta la gráfica cuando cambie el modo: el `document` emite el evento `tema:cambio` (al pulsar el botón de tema o al cambiar el sistema operativo).
- El color nunca es lo único que distingue una serie o un estado: leyenda, etiquetas de datos o la forma del semáforo (● ▲ ■).

```js
import { colorDeToken } from './tema';

function opciones(contenedor) {
    return {
        colores: ['primario', 'semaforo-verde', 'semaforo-amarillo', 'semaforo-rojo'].map((token) => colorDeToken(token, contenedor)),
        texto: colorDeToken('texto-secundario', contenedor),
        rejilla: colorDeToken('borde', contenedor),
    };
}

document.addEventListener('tema:cambio', () => grafica.actualizar(opciones(contenedor)));
```

## Movimiento

Las animaciones son sutiles y **están todas dentro de los componentes y de `app.css`**: las vistas no hacen nada. Reglas (las comprueba `tests/Feature/Diseno/MovimientoTest.php`):

- **Nada pasa de 300 ms** ni bloquea la interacción. La única animación continua es el aro de carga del botón, que gira mientras dura el envío.
- **Movimiento reducido** (`prefers-reduced-motion: reduce`): sin desplazamientos, escalas ni giros; como mucho un fundido de opacidad.

| Qué | Normal | Con movimiento reducido |
|---|---|---|
| Hover y foco de botones, campos, enlaces del menú, filas de tabla y tarjetas de acceso | Transición de color, sombra y borde de 180 ms (`transicion-suave`) | Cambio inmediato |
| Pulsar un botón | Se encoge al 97 % durante 60 ms | Sin escala |
| Aparición del contenido al cargar (`#contenido`) | Los bloques suben 6 px y aparecen, escalonados 15 ms (240 ms + 60 ms como mucho) | Fundido de 150 ms |
| Botón cargando | Aro que gira | Aro fijo |
| Icono del botón de tema | Entra girando y con fundido | Cambio inmediato |
| Cambio de tema | Círculo desde el botón, 300 ms | Fundido de 200 ms |
| Navegador sin View Transitions | Cambio de tema inmediato | Cambio de tema inmediato |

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

- Cabecera con el nombre de la aplicación, la persona con sesión y su **rol**, el botón "Cerrar sesión" y, en el extremo derecho, el botón de **tema** (sol / luna).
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

## Pantalla de inicio: bienvenida y accesos rápidos

La pantalla de inicio (`/`, un panel por rol) es la única que empieza por `x-ui.bienvenida` en lugar de `x-ui.encabezado-pagina`. Debajo, los accesos rápidos de su rol y las secciones del rol con su estado vacío mientras no tengan datos.

### Bienvenida

`x-ui.bienvenida` · el nombre de la sección, el saludo con el nombre (el `<h1>`), el rol, la fecha de hoy en la zona de presentación y una frase de qué se puede hacer (slot). `nivel` cambia el nivel del encabezado (solo para el catálogo).

```blade
<x-ui.bienvenida seccion="Mis proyectos" :nombre="auth()->user()->name" :rol="auth()->user()->rol->etiqueta()">
    Aquí tendrás tus proyectos asignados y su avance por fases, desde el inicio hasta el cierre.
</x-ui.bienvenida>
```

### Accesos rápidos

`x-ui.accesos-rapidos` + `x-ui.acceso-rapido` · rejilla de tarjetas (5 por fila en escritorio, 3 en tableta) dentro de una sección con su `<h2>`. Toda la tarjeta lleva al destino: el enlace del título se estira sobre ella y el anillo de foco se dibuja en la tarjeta (Modern Web Guidance, "card"). Sin `href`, es algo que llegará más adelante: tarjeta gris, sin enlace, con la insignia "Próximamente". `icono`: un nombre de [`x-ui.icono`](#icono).

```blade
<section aria-labelledby="titulo-accesos" class="flex flex-col gap-4">
    <h2 id="titulo-accesos" class="text-titulo-seccion font-semibold text-texto">Accesos rápidos</h2>
    <x-ui.accesos-rapidos>
        <x-ui.acceso-rapido titulo="Usuarios" icono="usuarios" :href="route('usuarios.index')">Crea cuentas, asigna roles y desactiva accesos.</x-ui.acceso-rapido>
        <x-ui.acceso-rapido titulo="Portafolio" icono="portafolio">Crearás proyectos y les asignarás un gerente.</x-ui.acceso-rapido>
    </x-ui.accesos-rapidos>
</section>
```

Cuando la spec 003 o la 005 lleguen, cambian su tarjeta "Próximamente" por una con `href` y sustituyen el estado vacío de su sección por el contenido real.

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

`x-formulario.boton` · variantes `primario` (por defecto, una por pantalla), `secundario` y `peligro`. Área de pulsación de 44 px y foco visible (anillo `foco` y halo).

```blade
<x-formulario.boton>Guardar cambios</x-formulario.boton>                          {{-- submit --}}
<x-formulario.boton variante="secundario" type="button">Vista previa</x-formulario.boton>
<x-formulario.boton variante="peligro">Sí, eliminar el riesgo</x-formulario.boton>
<x-formulario.boton :href="route('riesgos.create', $proyecto)">Nuevo riesgo</x-formulario.boton>   {{-- <a> con aspecto de botón --}}
```

- Con `href` se pinta un enlace: úsalo para **navegar**; para enviar datos, siempre un botón dentro de un formulario.
- Texto con verbo y objeto ("Guardar el riesgo", no "Aceptar").
- No desactives el botón para impedir el envío: deja enviar y muestra los errores.

Estados (todos en el catálogo, en los dos modos):

| Estado | Aspecto |
|---|---|
| Normal | `primario` y `peligro` llevan un degradado vertical contenido de su color a su tono de hover (`bg-linear-to-b/srgb`), con borde del tono oscuro; `secundario` es liso. |
| Hover | Color liso del tono de hover. |
| Foco (teclado) | Anillo `foco` de 3 px separado 2 px y halo suave (`shadow-halo`). |
| Pulsado | Se encoge al 97 % (sin movimiento reducido). |
| Deshabilitado (`disabled`) | Fondo `superficie-alterna`, texto `texto-secundario`, sin degradado y cursor de prohibido. Úsalo solo cuando la acción no esté disponible, no para validar. |
| Cargando | `aria-busy="true"`: aro delante del texto (gira; fijo con movimiento reducido) y cursor de progreso. |

**Cargando automático:** al enviar un formulario POST, el botón que lo envía pasa solo a cargando (`resources/js/botones.js`) y un segundo envío se ignora, así que no hay dobles envíos; al volver atrás el botón vuelve a estar libre. Los formularios GET (filtros) no cambian. Para pintar un botón ya cargando desde el servidor, usa `cargando`:

```blade
<x-formulario.boton cargando>Generando el informe…</x-formulario.boton>
```

**Contraste AA en todo el degradado:** el texto `texto-invertido` cumple 4,5:1 en los 101 puntos del recorrido de cada degradado (de `primario` a `primario-hover` y de `error` a `error-hover`), en claro y en oscuro; lo mismo los demás degradados de los componentes (bienvenida, cabecera de tabla, fase completada e icono de los accesos rápidos, este con 3:1). Lo comprueba `ModoOscuroTest`, que mide en sRGB, el mismo espacio en el que se pinta el degradado.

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

`x-formulario.opciones` · de **2 a 5 opciones exclusivas**, visibles como radios dentro de un `fieldset` con `legend`. `opciones`: `valor => [etiqueta, descripción]`. `id` cambia el id del grupo (`campo-{name}`), como en los demás controles.

```blade
<x-formulario.opciones name="enfoque" legend="Enfoque de desarrollo" requerido :opciones="[
    'predictivo' => ['Predictivo', 'Alcance y cronograma cerrados al planificar.'],
    'agil' => ['Ágil', 'Entregas cortas y alcance que evoluciona.'],
    'hibrido' => ['Híbrido', 'Combina ambos según el entregable.'],
]" />
```

### Fecha

`x-formulario.fecha` · campo para **escribir** una fecha (para **mostrar** una, [`x-ui.fecha`](#fechas-visibles)). Selector nativo del navegador; envía `AAAA-MM-DD` y lo muestra en el formato local. Acepta un `Carbon` o un texto como `value`. `min` y `max` limitan el selector, pero la validación de verdad es la del Form Request.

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

`x-ui.migas` · `items`: lista de `[texto, url]`; el último es la página actual (si no tiene url, apunta a la actual). Normalmente se pasan con `:migas` al encabezado. `etiqueta` cambia el nombre de la región ("Migas de pan") si hay dos en la página. Úsalas en cuanto la pantalla esté a más de un nivel del menú.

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

### Fechas visibles

`x-ui.fecha` · **toda fecha que se muestra pasa por aquí.** Las fechas se guardan en UTC (`app.timezone`, que no se cambia) y se muestran en la zona de presentación (`app.display_timezone`, Guayaquil) con el helper `App\Support\Fechas`. Pinta un `<time>` con su valor máquina. `formato`: `fecha` (05/12/2026), `fecha-hora` (05/12/2026 22:30, por defecto), `fecha-hora-segundos` o `larga` (Sábado, 5 de diciembre de 2026). `vacio`: el texto si no hay fecha.

```blade
<td><x-ui.fecha :valor="$usuario->ultimo_acceso_en" vacio="Nunca" /></td>
<dd><x-ui.fecha :valor="$registro->ocurrido_en" formato="fecha-hora-segundos" /></dd>
```

Fuera de un `<time>` (un texto oculto, un correo): `Fechas::formatear($fecha, 'fecha')`. Para "hoy" o "ahora" de la persona: `Fechas::ahora()`, no `now()` (a las 21:00 en Guayaquil ya es mañana en UTC). Las fechas que escribe la persona (filtros, formularios) se interpretan en `Fechas::zona()`.

### Enlace

`x-ui.enlace` · enlace de texto, siempre subrayado (no depende solo del color). Para un enlace con aspecto de botón, `x-formulario.boton` con `href`.

```blade
<x-ui.enlace :href="route('password.request')">¿Olvidaste tu contraseña?</x-ui.enlace>
```

Si el texto se repite en una lista ("Editar", "Ver detalle"), complétalo para lectores de pantalla: `Editar<span class="sr-only"> a {{ $usuario->name }}</span>`.

### Icono

`x-ui.icono` · trazo decorativo de 24 × 24 en el color del texto (`currentColor`), oculto a los lectores de pantalla: siempre acompaña a un texto. Nombres: `usuarios`, `bitacora`, `estado`, `portafolio`, `cuadro-de-mando`, `proyectos`, `sol` y `luna` (los del botón de tema). Un icono nuevo se añade al componente en un PR del sistema de diseño.

```blade
<x-ui.icono nombre="portafolio" class="size-5 text-primario" />
```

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

`x-ui.paginacion` · recibe un `LengthAwarePaginator` (`->paginate()`). Muestra "Página X de Y · del A al B de N", Anterior/Siguiente, la primera, la última y las vecinas de la actual (`aria-current="page"`). No pinta nada si hay una sola página. **No uses `$paginador->links()`**: su vista usa la paleta por defecto de Tailwind. `etiqueta` cambia el nombre de la región ("Paginación") si hay dos en la página.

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

El paso actual lleva `aria-current="step"`; el estado se distingue por ✓, número, borde discontinuo y un texto oculto "(completada)", "(fase actual)", "(pendiente)". Se adapta al ancho de **su contenedor** (consulta `@container`): en fila desde 42 rem y en columna por debajo, así que también cabe en una columna estrecha.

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

1. **axe DevTools** (extensión del navegador) en la pantalla, también con errores de validación y en su estado vacío: 0 problemas. **En los dos modos**: pulsa el botón del sol y la luna del encabezado (o emula `prefers-color-scheme` en las herramientas de desarrollo, pestaña *Rendering*). Espera a que termine la aparición del contenido (menos de 300 ms) antes de analizar.
2. **Teclado**, sin ratón: `Tab` y `Mayús+Tab` recorren todo en orden lógico y el foco se ve siempre; los formularios se completan y envían con el teclado; los radios cambian con las flechas; Esc cierra el diálogo y el foco vuelve al botón que lo abrió.
3. **Tamaños**: escritorio (1440 px) y tableta (768 px) con las herramientas de desarrollo; nada se sale de la pantalla en horizontal (las tablas se desplazan dentro de su región).
4. **Zoom al 200 %** y tamaño de letra grande del navegador: el contenido se reordena sin cortarse.
5. **Movimiento reducido** (emula `prefers-reduced-motion: reduce` en *Rendering*): nada se desplaza, escala ni gira; el aro de carga queda fijo y el cambio de tema es un fundido.

## Diseño congelado

**El diseño visual está congelado hasta la entrega.** Las specs 004 a 012 usan los componentes **tal como están** y **no proponen cambios visuales** (colores, degradados, sombras, radios, tipografía, animaciones ni disposición de un componente). Solo se admite un cambio de componente si es **necesario para la funcionalidad o la accesibilidad**, en un **PR propio** que aprueba Manuel. Un cambio de aspecto "para que quede mejor" no se acepta, tampoco en la spec 012.

## Cambiar o añadir un componente

- Solo por funcionalidad o accesibilidad mientras dure el [diseño congelado](#diseño-congelado).

- Un componente o token **nuevo o modificado** va en un **PR propio** (rama `chore/sistema-de-diseno-…`), no dentro de una spec, y lo revisa el responsable del sistema de diseño (Manuel).
- El PR incluye: el componente con su comentario de uso, tests en `tests/Feature/Diseno/ComponentesTest.php`, el ejemplo en el catálogo en los dos modos (`resources/views/diseno/catalogo.blade.php`), su sección en esta guía y, si es un color, su valor claro y oscuro con las parejas añadidas a `ModoOscuroTest`.
- Mientras tanto, la spec que lo necesita usa los componentes existentes o deja la pantalla con lo más parecido y lo indica en su PR.

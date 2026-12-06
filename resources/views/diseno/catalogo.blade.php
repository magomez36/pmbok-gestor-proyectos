{{-- Catálogo vivo del sistema de diseño (docs/sistema-de-diseno.md). Cada sección enseña un componente con datos de ejemplo. --}}
@extends('layouts.app')

@section('titulo', 'Sistema de diseño')

@php
    $colores = [
        ['Neutros', [
            ['fondo', 'bg-fondo', '#f8fafc', 'Fondo de la página'],
            ['superficie', 'bg-superficie', '#ffffff', 'Tarjetas, tablas, campos'],
            ['superficie-alterna', 'bg-superficie-alterna', '#f1f5f9', 'Cabecera de tabla'],
            ['borde', 'bg-borde', '#cbd5e1', 'Separadores decorativos'],
            ['borde-control', 'bg-borde-control', '#64748b', 'Borde de campos (4,8:1)'],
            ['texto', 'bg-texto', '#0f172a', 'Texto principal (17:1)'],
            ['texto-secundario', 'bg-texto-secundario', '#334155', 'Ayudas y metadatos (9,9:1)'],
        ]],
        ['Marca e interacción', [
            ['primario', 'bg-primario', '#1d4ed8', 'Botón primario, foco'],
            ['primario-hover', 'bg-primario-hover', '#1e40af', 'Botón primario al pasar el ratón'],
            ['primario-suave', 'bg-primario-suave', '#eff6ff', 'Fondo de lo seleccionado'],
            ['enlace', 'bg-enlace', '#1e40af', 'Enlaces (8,7:1)'],
        ]],
        ['Semánticos', [
            ['exito', 'bg-exito', '#166534', 'Correcto, activo'],
            ['advertencia', 'bg-advertencia', '#92400e', 'Atención'],
            ['error', 'bg-error', '#b91c1c', 'Error, peligro'],
            ['informacion', 'bg-informacion', '#075985', 'Información'],
        ]],
        ['Semáforo de los CMI', [
            ['semaforo-verde', 'bg-semaforo-verde', '#15803d', 'Dentro del plan'],
            ['semaforo-amarillo', 'bg-semaforo-amarillo', '#a16207', 'En riesgo'],
            ['semaforo-rojo', 'bg-semaforo-rojo', '#b91c1c', 'Fuera del plan'],
        ]],
    ];
    $hayFiltros = collect($filtros)->filter(fn ($valor) => filled($valor))->isNotEmpty();
@endphp

@section('progreso-ciclo')
    <x-ui.progreso-fases :pasos="[
        ['etiqueta' => 'Inicio', 'estado' => 'completado', 'url' => '#progreso'],
        ['etiqueta' => 'Planificación', 'estado' => 'completado', 'url' => '#progreso'],
        ['etiqueta' => 'Ejecución', 'estado' => 'actual', 'detalle' => 'Faltan 2 entregables por aceptar'],
        ['etiqueta' => 'Seguimiento y control', 'estado' => 'pendiente'],
        ['etiqueta' => 'Cierre', 'estado' => 'pendiente'],
    ]" />
@endsection

@section('contenido')
    <x-ui.encabezado-pagina titulo="Sistema de diseño"
        descripcion="Catálogo vivo de los tokens y componentes que usan todas las pantallas. La guía con el código de cada uno está en docs/sistema-de-diseno.md."
        :migas="[['Inicio', url('/')], ['Sistema de diseño']]">
        <x-slot:acciones>
            <x-formulario.boton variante="secundario" href="#confirmacion">Ir a la confirmación</x-formulario.boton>
            <x-formulario.boton href="#formulario">Ir al formulario</x-formulario.boton>
        </x-slot:acciones>
    </x-ui.encabezado-pagina>

    <x-ui.alerta tipo="informacion" titulo="El indicador de fases de arriba es un ejemplo">
        La spec 003 lo rellenará con las fases reales de cada proyecto mediante @@section('progreso-ciclo').
    </x-ui.alerta>

    <section aria-labelledby="titulo-colores" class="flex flex-col gap-4">
        <h2 id="titulo-colores" class="text-titulo-seccion font-semibold text-texto">Colores</h2>
        @foreach ($colores as [$grupo, $tokens])
            <h3 class="font-semibold text-texto">{{ $grupo }}</h3>
            <ul class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,13rem),1fr))] gap-3">
                @foreach ($tokens as [$nombre, $clase, $hex, $uso])
                    <li class="flex items-center gap-3 rounded-tarjeta border border-borde bg-superficie p-3">
                        <span aria-hidden="true" class="size-10 shrink-0 rounded-control border border-borde-control {{ $clase }}"></span>
                        <span class="flex flex-col">
                            <code class="font-mono text-pequeno font-semibold text-texto">{{ $nombre }}</code>
                            <span class="text-pequeno text-texto-secundario">{{ $uso }} · {{ $hex }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endforeach
    </section>

    <section aria-labelledby="titulo-tipografia" class="flex flex-col gap-3">
        <h2 id="titulo-tipografia" class="text-titulo-seccion font-semibold text-texto">Tipografía</h2>
        <x-ui.tarjeta>
            <p class="text-titulo-pagina font-bold text-texto">Título de página (text-titulo-pagina)</p>
            <p class="text-titulo-seccion font-semibold text-texto">Título de sección (text-titulo-seccion)</p>
            <p class="text-titulo-tarjeta font-semibold text-texto">Título de tarjeta (text-titulo-tarjeta)</p>
            <p class="text-cuerpo text-texto">Texto del cuerpo (text-cuerpo). Las fuentes son las del sistema operativo.</p>
            <p class="text-pequeno text-texto-secundario">Texto pequeño y secundario (text-pequeno text-texto-secundario).</p>
            <p class="text-cifra font-bold text-texto">1,05</p>
        </x-ui.tarjeta>
    </section>

    <section aria-labelledby="titulo-botones" class="flex flex-col gap-3">
        <h2 id="titulo-botones" class="text-titulo-seccion font-semibold text-texto">Botones y enlaces</h2>
        <x-ui.tarjeta>
            <x-formulario.acciones>
                <x-formulario.boton type="button">Primario</x-formulario.boton>
                <x-formulario.boton type="button" variante="secundario">Secundario</x-formulario.boton>
                <x-formulario.boton type="button" variante="peligro">Peligro</x-formulario.boton>
                <x-formulario.boton variante="secundario" :href="url('/')">Botón que navega</x-formulario.boton>
                <x-ui.enlace :href="url('/')">Enlace de texto</x-ui.enlace>
            </x-formulario.acciones>
        </x-ui.tarjeta>
    </section>

    <section id="formulario" aria-labelledby="titulo-formulario" class="flex scroll-mt-4 flex-col gap-3">
        <h2 id="titulo-formulario" class="text-titulo-seccion font-semibold text-texto">Formulario</h2>
        <p class="max-w-lectura text-texto-secundario">Envíalo vacío para ver el resumen de errores y los errores en línea.</p>

        <x-formulario.resumen-errores />

        <x-ui.tarjeta class="max-w-formulario">
            <x-formulario.formulario :action="route('diseno.validar')" titulo="titulo-formulario" novalidate>
                <x-formulario.campo name="nombre" label="Nombre del riesgo" maxlength="120" ayuda="Una frase corta que lo identifique." requerido />
                <x-formulario.opciones name="prioridad" legend="Prioridad" requerido :opciones="[
                    'baja' => ['Baja', 'Se revisa en la reunión mensual.'],
                    'media' => ['Media', 'Se revisa cada semana.'],
                    'alta' => ['Alta', 'Necesita un plan de respuesta ya.'],
                ]" />
                <x-formulario.seleccion name="categoria" label="Categoría" vacia="Elige una categoría" requerido :opciones="[
                    'tecnico' => 'Técnico', 'externo' => 'Externo', 'organizacional' => 'Organizacional',
                    'gestion' => 'Gestión del proyecto', 'legal' => 'Legal', 'financiero' => 'Financiero',
                ]" />
                <x-formulario.fecha name="fecha_limite" label="Fecha límite" requerido ayuda="No puede ser anterior a hoy." />
                <x-formulario.area-texto name="descripcion" label="Descripción" maxlength="2000" ayuda="Opcional. Causa, efecto y a quién afecta." />
                <x-formulario.acciones>
                    <x-formulario.boton>Validar el formulario</x-formulario.boton>
                    <x-ui.enlace :href="route('diseno.catalogo')">Cancelar</x-ui.enlace>
                </x-formulario.acciones>
            </x-formulario.formulario>
        </x-ui.tarjeta>
    </section>

    <section aria-labelledby="titulo-mensajes" class="flex flex-col gap-3">
        <h2 id="titulo-mensajes" class="text-titulo-seccion font-semibold text-texto">Alertas, insignias y semáforos</h2>
        <div class="grid gap-3 lg:grid-cols-2">
            <x-ui.alerta tipo="exito">Los cambios se guardaron.</x-ui.alerta>
            <x-ui.alerta tipo="informacion">La línea base se congela al aprobar el plan.</x-ui.alerta>
            <x-ui.alerta tipo="advertencia" titulo="Faltan entregables">Sube el acta de constitución para avanzar a Planificación.</x-ui.alerta>
            <x-ui.alerta tipo="error" titulo="No se pudo cerrar el proyecto">Hay 2 solicitudes de cambio pendientes.</x-ui.alerta>
        </div>
        <x-ui.tarjeta>
            <p class="flex flex-wrap items-center gap-2">
                <x-ui.insignia>Borrador</x-ui.insignia>
                <x-ui.insignia tipo="primario">En curso</x-ui.insignia>
                <x-ui.insignia tipo="exito">Aprobado</x-ui.insignia>
                <x-ui.insignia tipo="advertencia">Pendiente</x-ui.insignia>
                <x-ui.insignia tipo="error">Rechazado</x-ui.insignia>
                <x-ui.insignia tipo="informacion">Archivado</x-ui.insignia>
            </p>
            <p class="flex flex-wrap items-center gap-2">
                <x-ui.semaforo estado="verde">CPI 1,05 · dentro del presupuesto</x-ui.semaforo>
                <x-ui.semaforo estado="amarillo">SPI 0,92 · en riesgo</x-ui.semaforo>
                <x-ui.semaforo estado="rojo">SPI 0,78 · fuera del plan</x-ui.semaforo>
            </p>
        </x-ui.tarjeta>
    </section>

    <section aria-labelledby="titulo-indicadores" class="flex flex-col gap-3">
        <h2 id="titulo-indicadores" class="text-titulo-seccion font-semibold text-texto">Indicadores y datos</h2>
        <x-ui.indicadores>
            <x-ui.indicador etiqueta="Índice de desempeño del costo (CPI)" valor="1,05"><x-ui.semaforo estado="verde">Dentro del presupuesto</x-ui.semaforo></x-ui.indicador>
            <x-ui.indicador etiqueta="Índice de desempeño del cronograma (SPI)" valor="0,92"><x-ui.semaforo estado="amarillo">En riesgo</x-ui.semaforo></x-ui.indicador>
            <x-ui.indicador etiqueta="Proyectos activos" valor="7" />
        </x-ui.indicadores>
        <x-ui.tarjeta titulo="Ficha del proyecto" id="titulo-ficha" nivel="3" class="max-w-lectura">
            <x-ui.datos>
                <dt>Gerente</dt>
                <dd>Carlos Ruiz</dd>
                <dt>Inicio</dt>
                <dd>15/03/2026</dd>
                <dt>Presupuesto</dt>
                <dd>45 000,00 USD</dd>
            </x-ui.datos>
            <x-slot:acciones>
                <x-formulario.boton variante="secundario" type="button">Editar la ficha</x-formulario.boton>
            </x-slot:acciones>
        </x-ui.tarjeta>
    </section>

    <section id="tabla" aria-labelledby="titulo-tabla" class="flex scroll-mt-4 flex-col gap-3">
        <h2 id="titulo-tabla" class="text-titulo-seccion font-semibold text-texto">Filtros, tabla y paginación</h2>
        <x-ui.barra-filtros :action="route('diseno.catalogo')" etiqueta="Filtrar los riesgos de ejemplo" :activos="$hayFiltros">
            <x-formulario.campo name="buscar" type="search" label="Buscar por nombre" :value="$filtros['buscar'] ?? ''" autocomplete="off" />
            <x-formulario.seleccion name="estado" label="Semáforo" vacia="Todos" :value="$filtros['estado'] ?? null" :opciones="['verde' => 'Verde', 'amarillo' => 'Amarillo', 'rojo' => 'Rojo']" />
            <x-formulario.fecha name="desde" label="Desde (fecha)" :value="$filtros['desde'] ?? null" />
        </x-ui.barra-filtros>

        <x-ui.tabla id="riesgos" :titulo="$paginador->total().' riesgos de ejemplo, ordenados por código (los filtros no se aplican: es una demostración)'">
            <x-slot:cabecera>
                <th scope="col">Código</th>
                <th scope="col">Nombre</th>
                <th scope="col">Semáforo</th>
                <th scope="col"><span class="sr-only">Acciones</span></th>
            </x-slot:cabecera>
            @foreach ($paginador as $fila)
                <tr>
                    <th scope="row">{{ $fila['codigo'] }}</th>
                    <td>{{ $fila['nombre'] }}</td>
                    <td><x-ui.semaforo :estado="$fila['estado']">{{ ucfirst($fila['estado']) }}</x-ui.semaforo></td>
                    <td><x-ui.enlace href="#tabla" class="inline-flex min-h-11 items-center">Ver<span class="sr-only"> {{ $fila['codigo'] }}</span></x-ui.enlace></td>
                </tr>
            @endforeach
        </x-ui.tabla>
        <x-ui.paginacion :paginador="$paginador" />

        <h3 class="font-semibold text-texto">Estado vacío</h3>
        <x-ui.tabla id="vacia" titulo="0 lecciones aprendidas" :vacia="true">
            <x-slot:vacio>
                <x-ui.estado-vacio titulo="Todavía no hay lecciones aprendidas.">
                    Registra lo que el equipo aprendió en cada fase: estarán disponibles para los próximos proyectos.
                    <x-slot:acciones><x-formulario.boton type="button">Registrar la primera lección</x-formulario.boton></x-slot:acciones>
                </x-ui.estado-vacio>
            </x-slot:vacio>
        </x-ui.tabla>
    </section>

    <section id="confirmacion" aria-labelledby="titulo-confirmacion" class="flex scroll-mt-4 flex-col gap-3">
        <h2 id="titulo-confirmacion" class="text-titulo-seccion font-semibold text-texto">Confirmación de acciones destructivas</h2>
        <p class="max-w-lectura text-texto-secundario">En modo diálogo: el botón abre un diálogo modal nativo con el foco en Cancelar; Esc lo cierra.</p>
        <div>
            <x-ui.confirmacion titulo="¿Eliminar el riesgo R-003?" :action="route('diseno.confirmar')" confirmar="Sí, eliminar el riesgo"
                disparador="Eliminar el riesgo…" id="eliminar-riesgo">
                <ul>
                    <li>El riesgo y su plan de respuesta dejarán de aparecer en el registro.</li>
                    <li>La bitácora conservará quién lo eliminó y cuándo.</li>
                </ul>
            </x-ui.confirmacion>
        </div>
    </section>
@endsection

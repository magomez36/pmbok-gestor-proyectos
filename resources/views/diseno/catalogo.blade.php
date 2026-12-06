{{--
    Catálogo vivo del sistema de diseño (docs/sistema-de-diseno.md). Cada sección enseña un componente con datos de
    ejemplo y sus estados, en modo claro y en modo oscuro a la vez (data-modo), sea cual sea el tema de la página.
    El panel oscuro repite los ejemplos con ids y nombres de región propios ($s) para que no se dupliquen.
--}}
@extends('layouts.app')

@section('titulo', 'Sistema de diseño')

@php
    $modos = ['claro' => 'Modo claro', 'oscuro' => 'Modo oscuro'];
    $colores = [
        ['Neutros', [
            ['fondo', 'bg-fondo', 'Fondo de la página'],
            ['superficie', 'bg-superficie', 'Tarjetas, tablas, campos'],
            ['superficie-alterna', 'bg-superficie-alterna', 'Cabecera de tabla'],
            ['borde', 'bg-borde', 'Separadores decorativos'],
            ['borde-control', 'bg-borde-control', 'Borde de campos y botones'],
            ['texto', 'bg-texto', 'Texto principal'],
            ['texto-secundario', 'bg-texto-secundario', 'Ayudas y metadatos'],
            ['texto-invertido', 'bg-texto-invertido', 'Texto sobre primario y error'],
        ]],
        ['Marca e interacción', [
            ['primario', 'bg-primario', 'Botón primario, elemento activo'],
            ['primario-hover', 'bg-primario-hover', 'Botón primario al pasar el ratón'],
            ['primario-suave', 'bg-primario-suave', 'Fondo de lo seleccionado'],
            ['enlace', 'bg-enlace', 'Enlaces'],
            ['foco', 'bg-foco', 'Anillo de foco'],
        ]],
        ['Semánticos', [
            ['exito', 'bg-exito', 'Correcto, activo'],
            ['exito-suave', 'bg-exito-suave', 'Fondo de éxito'],
            ['advertencia', 'bg-advertencia', 'Atención'],
            ['advertencia-suave', 'bg-advertencia-suave', 'Fondo de advertencia'],
            ['error', 'bg-error', 'Error, peligro'],
            ['error-hover', 'bg-error-hover', 'Botón de peligro al pasar el ratón'],
            ['error-suave', 'bg-error-suave', 'Fondo de error'],
            ['informacion', 'bg-informacion', 'Información'],
            ['informacion-suave', 'bg-informacion-suave', 'Fondo de información'],
        ]],
        ['Semáforo de los CMI', [
            ['semaforo-verde', 'bg-semaforo-verde', 'Dentro del plan'],
            ['semaforo-verde-suave', 'bg-semaforo-verde-suave', 'Fondo del semáforo verde'],
            ['semaforo-verde-texto', 'bg-semaforo-verde-texto', 'Texto del semáforo verde'],
            ['semaforo-amarillo', 'bg-semaforo-amarillo', 'En riesgo'],
            ['semaforo-amarillo-suave', 'bg-semaforo-amarillo-suave', 'Fondo del semáforo amarillo'],
            ['semaforo-amarillo-texto', 'bg-semaforo-amarillo-texto', 'Texto del semáforo amarillo'],
            ['semaforo-rojo', 'bg-semaforo-rojo', 'Fuera del plan'],
            ['semaforo-rojo-suave', 'bg-semaforo-rojo-suave', 'Fondo del semáforo rojo'],
            ['semaforo-rojo-texto', 'bg-semaforo-rojo-texto', 'Texto del semáforo rojo'],
        ]],
    ];
    $iconos = ['usuarios', 'bitacora', 'estado', 'portafolio', 'cuadro-de-mando', 'proyectos', 'sol', 'luna'];
    $fases = fn (string $s) => [
        ['etiqueta' => 'Inicio', 'estado' => 'completado', 'url' => '#progreso'.$s],
        ['etiqueta' => 'Planificación', 'estado' => 'completado', 'url' => '#progreso'.$s],
        ['etiqueta' => 'Ejecución', 'estado' => 'actual', 'detalle' => 'Faltan 2 entregables por aceptar'],
        ['etiqueta' => 'Seguimiento y control', 'estado' => 'pendiente'],
        ['etiqueta' => 'Cierre', 'estado' => 'pendiente'],
    ];
    $hayFiltros = collect($filtros)->filter(fn ($valor) => filled($valor))->isNotEmpty();
    $panel = 'flex min-w-0 flex-col gap-4 rounded-tarjeta border border-borde p-4 sm:p-5';
    $tituloPanel = 'text-pequeno font-semibold tracking-wide text-texto-secundario uppercase';
@endphp

@section('progreso-ciclo')
    <x-ui.progreso-fases :pasos="$fases('')" />
@endsection

@section('contenido')
    <x-ui.encabezado-pagina titulo="Sistema de diseño"
        descripcion="Catálogo vivo de los tokens y componentes que usan todas las pantallas, en modo claro y en modo oscuro. La guía con el código de cada uno está en docs/sistema-de-diseno.md."
        :migas="[['Inicio', url('/')], ['Sistema de diseño']]">
        <x-slot:acciones>
            <x-formulario.boton variante="secundario" href="#confirmacion">Ir a la confirmación</x-formulario.boton>
            <x-formulario.boton href="#formulario">Ir al formulario</x-formulario.boton>
        </x-slot:acciones>
    </x-ui.encabezado-pagina>

    <x-ui.alerta tipo="informacion" titulo="Cada ejemplo aparece en los dos modos">
        Las vistas no hacen nada especial para el modo oscuro: basta con usar los tokens. El tema de toda la página se elige
        con el botón del sol y la luna del encabezado. El indicador de fases de arriba es un ejemplo: la spec 003 lo rellenará con
        las fases reales de cada proyecto mediante @@section('progreso-ciclo').
    </x-ui.alerta>

    <section aria-labelledby="titulo-colores" class="flex flex-col gap-4">
        <h2 id="titulo-colores" class="text-titulo-seccion font-semibold text-texto">Colores</h2>
        <div class="grid gap-4 xl:grid-cols-2">
            @foreach ($modos as $modo => $nombreModo)
                <div data-modo="{{ $modo }}" class="{{ $panel }}">
                    <h3 class="{{ $tituloPanel }}">{{ $nombreModo }}</h3>
                    @foreach ($colores as [$grupo, $lista])
                        <h4 class="font-semibold text-texto">{{ $grupo }}</h4>
                        <ul class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,15rem),1fr))] gap-3">
                            @foreach ($lista as [$nombre, $clase, $uso])
                                <li class="flex items-center gap-3 rounded-tarjeta border border-borde bg-superficie p-3">
                                    <span aria-hidden="true" class="size-10 shrink-0 rounded-control border border-borde-control {{ $clase }}"></span>
                                    <span class="flex min-w-0 flex-col">
                                        <code class="font-mono text-pequeno font-semibold text-texto">{{ $nombre }}</code>
                                        <span class="text-pequeno text-texto-secundario">{{ $uso }} · {{ $tokens[$nombre][$modo] ?? '' }}</span>
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endforeach
                </div>
            @endforeach
        </div>
    </section>

    <section aria-labelledby="titulo-tipografia" class="flex flex-col gap-4">
        <h2 id="titulo-tipografia" class="text-titulo-seccion font-semibold text-texto">Tipografía</h2>
        <div class="grid gap-4 xl:grid-cols-2">
            @foreach ($modos as $modo => $nombreModo)
                <div data-modo="{{ $modo }}" class="{{ $panel }}">
                    <h3 class="{{ $tituloPanel }}">{{ $nombreModo }}</h3>
                    <x-ui.tarjeta>
                        <p class="text-titulo-pagina font-bold text-texto">Título de página</p>
                        <p class="text-titulo-seccion font-semibold text-texto">Título de sección</p>
                        <p class="text-titulo-tarjeta font-semibold text-texto">Título de tarjeta</p>
                        <p class="text-cuerpo text-texto">Texto del cuerpo. Las fuentes son las del sistema operativo.</p>
                        <p class="text-pequeno text-texto-secundario">Texto pequeño y secundario.</p>
                        <p class="text-cifra font-bold text-texto">1,05</p>
                    </x-ui.tarjeta>
                </div>
            @endforeach
        </div>
    </section>

    <section aria-labelledby="titulo-botones" class="flex flex-col gap-4">
        <h2 id="titulo-botones" class="text-titulo-seccion font-semibold text-texto">Botones, enlaces e iconos</h2>
        <div class="grid gap-4 xl:grid-cols-2">
            @foreach ($modos as $modo => $nombreModo)
                <div data-modo="{{ $modo }}" class="{{ $panel }}">
                    <h3 class="{{ $tituloPanel }}">{{ $nombreModo }}</h3>
                    <x-ui.tarjeta>
                        <x-formulario.acciones>
                            <x-formulario.boton type="button">Primario</x-formulario.boton>
                            <x-formulario.boton type="button" variante="secundario">Secundario</x-formulario.boton>
                            <x-formulario.boton type="button" variante="peligro">Peligro</x-formulario.boton>
                            <x-formulario.boton type="button" disabled>Deshabilitado</x-formulario.boton>
                            <x-formulario.boton type="button" cargando>Guardando…</x-formulario.boton>
                            <x-formulario.boton variante="secundario" :href="url('/')">Botón que navega</x-formulario.boton>
                            <x-ui.enlace :href="url('/')">Enlace de texto</x-ui.enlace>
                        </x-formulario.acciones>
                        <p class="flex items-center gap-3 text-pequeno text-texto-secundario">
                            <x-ui.boton-tema :id="'boton-tema-'.$modo" />
                            <span>Botón de tema: en modo {{ $modo }} muestra {{ $modo === 'claro' ? 'la luna («Activar modo oscuro»)' : 'el sol («Activar modo claro»)' }}. Cambia el tema de toda la página, como el del encabezado.</span>
                        </p>
                        <ul class="flex flex-wrap gap-4">
                            @foreach ($iconos as $icono)
                                <li class="flex items-center gap-2 text-pequeno text-texto-secundario">
                                    <x-ui.icono :nombre="$icono" class="text-primario" />
                                    <code class="font-mono">{{ $icono }}</code>
                                </li>
                            @endforeach
                        </ul>
                    </x-ui.tarjeta>
                </div>
            @endforeach
        </div>
    </section>

    <section id="formulario" aria-labelledby="titulo-formulario" class="flex scroll-mt-4 flex-col gap-4">
        <h2 id="titulo-formulario" class="text-titulo-seccion font-semibold text-texto">Formulario</h2>
        <p class="max-w-lectura text-texto-secundario">Envía cualquiera de los dos vacío para ver el resumen de errores y los errores en línea.</p>

        <x-formulario.resumen-errores />

        <div class="grid gap-4 xl:grid-cols-2">
            @foreach ($modos as $modo => $nombreModo)
                @php($s = $modo === 'claro' ? '' : '-oscuro')
                <div data-modo="{{ $modo }}" class="{{ $panel }}">
                    <h3 id="formulario-{{ $modo }}" class="{{ $tituloPanel }}">Formulario de ejemplo · {{ $nombreModo }}</h3>
                    <x-ui.tarjeta>
                        <x-formulario.formulario :action="route('diseno.validar')" :titulo="'formulario-'.$modo" novalidate>
                            <x-formulario.campo name="nombre" :id="'campo-nombre'.$s" label="Nombre del riesgo" maxlength="120" ayuda="Una frase corta que lo identifique." requerido />
                            <x-formulario.opciones name="prioridad" :id="'campo-prioridad'.$s" legend="Prioridad" requerido :opciones="[
                                'baja' => ['Baja', 'Se revisa en la reunión mensual.'],
                                'media' => ['Media', 'Se revisa cada semana.'],
                                'alta' => ['Alta', 'Necesita un plan de respuesta ya.'],
                            ]" />
                            <x-formulario.seleccion name="categoria" :id="'campo-categoria'.$s" label="Categoría" vacia="Elige una categoría" requerido :opciones="[
                                'tecnico' => 'Técnico', 'externo' => 'Externo', 'organizacional' => 'Organizacional',
                                'gestion' => 'Gestión del proyecto', 'legal' => 'Legal', 'financiero' => 'Financiero',
                            ]" />
                            <x-formulario.fecha name="fecha_limite" :id="'campo-fecha_limite'.$s" label="Fecha límite" requerido ayuda="No puede ser anterior a hoy." />
                            <x-formulario.area-texto name="descripcion" :id="'campo-descripcion'.$s" label="Descripción" maxlength="2000" ayuda="Opcional. Causa, efecto y a quién afecta." />
                            <x-formulario.acciones>
                                <x-formulario.boton>Validar el formulario</x-formulario.boton>
                                <x-ui.enlace :href="route('diseno.catalogo')">Cancelar</x-ui.enlace>
                            </x-formulario.acciones>
                        </x-formulario.formulario>
                    </x-ui.tarjeta>
                </div>
            @endforeach
        </div>
    </section>

    <section aria-labelledby="titulo-mensajes" class="flex flex-col gap-4">
        <h2 id="titulo-mensajes" class="text-titulo-seccion font-semibold text-texto">Alertas, insignias y semáforos</h2>
        <div class="grid gap-4 xl:grid-cols-2">
            @foreach ($modos as $modo => $nombreModo)
                <div data-modo="{{ $modo }}" class="{{ $panel }}">
                    <h3 class="{{ $tituloPanel }}">{{ $nombreModo }}</h3>
                    <x-ui.alerta tipo="exito">Los cambios se guardaron.</x-ui.alerta>
                    <x-ui.alerta tipo="informacion">La línea base se congela al aprobar el plan.</x-ui.alerta>
                    <x-ui.alerta tipo="advertencia" titulo="Faltan entregables">Sube el acta de constitución para avanzar a Planificación.</x-ui.alerta>
                    <x-ui.alerta tipo="error" titulo="No se pudo cerrar el proyecto">Hay 2 solicitudes de cambio pendientes.</x-ui.alerta>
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
                </div>
            @endforeach
        </div>
    </section>

    <section aria-labelledby="titulo-indicadores" class="flex flex-col gap-4">
        <h2 id="titulo-indicadores" class="text-titulo-seccion font-semibold text-texto">Indicadores, datos y fechas</h2>
        <div class="grid gap-4 xl:grid-cols-2">
            @foreach ($modos as $modo => $nombreModo)
                @php($s = $modo === 'claro' ? '' : '-oscuro')
                @php($sufijo = $modo === 'claro' ? '' : ' (modo oscuro)')
                <div data-modo="{{ $modo }}" class="{{ $panel }}">
                    <h3 class="{{ $tituloPanel }}">{{ $nombreModo }}</h3>
                    <x-ui.indicadores>
                        <x-ui.indicador etiqueta="Índice de desempeño del costo (CPI)" valor="1,05"><x-ui.semaforo estado="verde">Dentro del presupuesto</x-ui.semaforo></x-ui.indicador>
                        <x-ui.indicador etiqueta="Índice de desempeño del cronograma (SPI)" valor="0,92"><x-ui.semaforo estado="amarillo">En riesgo</x-ui.semaforo></x-ui.indicador>
                        <x-ui.indicador etiqueta="Proyectos activos" valor="7" />
                    </x-ui.indicadores>
                    <x-ui.tarjeta :titulo="'Ficha del proyecto'.$sufijo" :id="'titulo-ficha'.$s" nivel="4">
                        <x-ui.datos>
                            <dt>Gerente</dt>
                            <dd>Carlos Ruiz</dd>
                            <dt>Presupuesto</dt>
                            <dd>45 000,00 USD</dd>
                            <dt>Aprobado el</dt>
                            <dd><x-ui.fecha :valor="$fechaDeEjemplo" formato="fecha" /></dd>
                            <dt>Última revisión</dt>
                            <dd><x-ui.fecha :valor="$fechaDeEjemplo" /></dd>
                            <dt>Registrado</dt>
                            <dd><x-ui.fecha :valor="$fechaDeEjemplo" formato="fecha-hora-segundos" /></dd>
                            <dt>Fecha larga</dt>
                            <dd><x-ui.fecha :valor="$fechaDeEjemplo" formato="larga" /></dd>
                        </x-ui.datos>
                        <x-slot:acciones>
                            <x-formulario.boton variante="secundario" type="button">Editar la ficha</x-formulario.boton>
                        </x-slot:acciones>
                    </x-ui.tarjeta>
                </div>
            @endforeach
        </div>
        <p class="max-w-lectura text-pequeno text-texto-secundario">
            Las fechas de ejemplo están guardadas en UTC (06/12/2026 03:30:15) y se muestran en la zona de presentación
            ({{ \App\Support\Fechas::zona() }}) con x-ui.fecha.
        </p>
    </section>

    <section id="inicio" aria-labelledby="titulo-inicio" class="flex scroll-mt-4 flex-col gap-4">
        <h2 id="titulo-inicio" class="text-titulo-seccion font-semibold text-texto">Bienvenida y accesos rápidos</h2>
        <p class="max-w-lectura text-texto-secundario">Solo para la pantalla de inicio. Allí la bienvenida lleva el &lt;h1&gt;; aquí, un encabezado de nivel 4.</p>
        <div class="grid gap-4 xl:grid-cols-2">
            @foreach ($modos as $modo => $nombreModo)
                @php($s = $modo === 'claro' ? '' : '-oscuro')
                <div data-modo="{{ $modo }}" class="{{ $panel }}">
                    <h3 class="{{ $tituloPanel }}">{{ $nombreModo }}</h3>
                    <x-ui.bienvenida seccion="Panel de la PMO" nombre="Laura Méndez" rol="Superadmin" nivel="4" :id="'bienvenida'.$s">
                        Desde aquí gestionas las cuentas del equipo y revisas la bitácora.
                    </x-ui.bienvenida>
                    <x-ui.accesos-rapidos>
                        <x-ui.acceso-rapido titulo="Usuarios" icono="usuarios" href="#inicio" nivel="4">Crea cuentas y asigna roles.</x-ui.acceso-rapido>
                        <x-ui.acceso-rapido titulo="Portafolio" icono="portafolio" nivel="4">Llegará más adelante.</x-ui.acceso-rapido>
                    </x-ui.accesos-rapidos>
                </div>
            @endforeach
        </div>
    </section>

    <section id="tabla" aria-labelledby="titulo-tabla" class="flex scroll-mt-4 flex-col gap-4">
        <h2 id="titulo-tabla" class="text-titulo-seccion font-semibold text-texto">Filtros, tabla, paginación y migas</h2>
        <div class="grid gap-4 xl:grid-cols-2">
            @foreach ($modos as $modo => $nombreModo)
                @php($s = $modo === 'claro' ? '' : '-oscuro')
                @php($sufijo = $modo === 'claro' ? '' : ' (modo oscuro)')
                <div data-modo="{{ $modo }}" class="{{ $panel }}">
                    <h3 class="{{ $tituloPanel }}">{{ $nombreModo }}</h3>
                    <x-ui.migas :etiqueta="'Migas de pan de ejemplo'.$sufijo" :items="[['Portafolio', '#tabla'], ['Proyecto Atlas', '#tabla'], ['Riesgos']]" />
                    <x-ui.barra-filtros :action="route('diseno.catalogo')" :etiqueta="'Filtrar los riesgos de ejemplo'.$sufijo" :activos="$hayFiltros">
                        <x-formulario.campo name="buscar" :id="'campo-buscar'.$s" type="search" label="Buscar por nombre" :value="$filtros['buscar'] ?? ''" autocomplete="off" />
                        <x-formulario.seleccion name="estado" :id="'campo-estado'.$s" label="Semáforo" vacia="Todos" :value="$filtros['estado'] ?? null" :opciones="['verde' => 'Verde', 'amarillo' => 'Amarillo', 'rojo' => 'Rojo']" />
                        <x-formulario.fecha name="desde" :id="'campo-desde'.$s" label="Desde (fecha)" :value="$filtros['desde'] ?? null" />
                    </x-ui.barra-filtros>

                    <x-ui.tabla :id="'riesgos'.$s" :titulo="$paginador->total().' riesgos de ejemplo'.$sufijo.', ordenados por código (los filtros no se aplican: es una demostración)'">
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
                                <td><x-ui.enlace href="#tabla">Ver<span class="sr-only"> {{ $fila['codigo'] }}</span></x-ui.enlace></td>
                            </tr>
                        @endforeach
                    </x-ui.tabla>
                    <x-ui.paginacion :paginador="$paginador" :etiqueta="'Paginación'.$sufijo" />

                    <h4 class="font-semibold text-texto">Estado vacío</h4>
                    <x-ui.tabla :id="'vacia'.$s" :titulo="'0 lecciones aprendidas'.$sufijo" :vacia="true">
                        <x-slot:vacio>
                            <x-ui.estado-vacio titulo="Todavía no hay lecciones aprendidas.">
                                Registra lo que el equipo aprendió en cada fase: estarán disponibles para los próximos proyectos.
                                <x-slot:acciones><x-formulario.boton type="button">Registrar la primera lección</x-formulario.boton></x-slot:acciones>
                            </x-ui.estado-vacio>
                        </x-slot:vacio>
                    </x-ui.tabla>
                </div>
            @endforeach
        </div>
    </section>

    <section id="progreso" aria-labelledby="titulo-progreso" class="flex scroll-mt-4 flex-col gap-4">
        <h2 id="titulo-progreso" class="text-titulo-seccion font-semibold text-texto">Progreso de fases</h2>
        <div class="grid gap-4 xl:grid-cols-2">
            @foreach ($modos as $modo => $nombreModo)
                <div id="progreso-{{ $modo }}" data-modo="{{ $modo }}" class="{{ $panel }} scroll-mt-4">
                    <h3 class="{{ $tituloPanel }}">{{ $nombreModo }}</h3>
                    <x-ui.progreso-fases :pasos="$fases('-'.$modo)" :titulo="'Progreso de ejemplo · '.$nombreModo" />
                </div>
            @endforeach
        </div>
    </section>

    <section id="confirmacion" aria-labelledby="titulo-confirmacion" class="flex scroll-mt-4 flex-col gap-4">
        <h2 id="titulo-confirmacion" class="text-titulo-seccion font-semibold text-texto">Confirmación de acciones destructivas</h2>
        <p class="max-w-lectura text-texto-secundario">En modo diálogo: el botón abre un diálogo modal nativo con el foco en Cancelar; Esc lo cierra.</p>
        <div class="grid gap-4 xl:grid-cols-2">
            @foreach ($modos as $modo => $nombreModo)
                @php($s = $modo === 'claro' ? '' : '-oscuro')
                <div data-modo="{{ $modo }}" class="{{ $panel }}">
                    <h3 class="{{ $tituloPanel }}">{{ $nombreModo }}</h3>
                    <div>
                        <x-ui.confirmacion titulo="¿Eliminar el riesgo R-003?" :action="route('diseno.confirmar')" confirmar="Sí, eliminar el riesgo"
                            disparador="Eliminar el riesgo…" :id="'eliminar-riesgo'.$s">
                            <ul>
                                <li>El riesgo y su plan de respuesta dejarán de aparecer en el registro.</li>
                                <li>La bitácora conservará quién lo eliminó y cuándo.</li>
                            </ul>
                        </x-ui.confirmacion>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endsection

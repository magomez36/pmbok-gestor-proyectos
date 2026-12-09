{{--
    Layout base (spec 001; la 002 añade usuario, menú por rol y avisos; el sistema de diseño lo reorganiza).
    Guía: docs/sistema-de-diseno.md → "Layout". Secciones que rellena cada vista:
    - @section('titulo'): <title> de la pestaña.
    - @section('contenido'): el contenido de la página (con x-ui.encabezado-pagina al principio).
    - @section('progreso-ciclo'): opcional, el indicador de fases de un proyecto (spec 003, x-ui.progreso-fases).
    - @push('menu'): enlaces del menú principal de cada spec (x-ui.menu-enlace dentro de un <li>, con @can).
    Accesible: idioma, landmarks, enlace para saltar al contenido, foco visible y avisos anunciados sin mover el foco.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('layouts.partes.esquema-color')
    <title>@yield('titulo') · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-fondo font-sans text-cuerpo text-texto antialiased">
    <a href="#contenido"
       class="sr-only focus:not-sr-only focus:absolute focus:start-4 focus:top-4 focus:z-10 focus:rounded-control focus:bg-superficie focus:px-4 focus:py-2 focus:font-semibold focus:text-enlace focus:shadow-dialogo">
        Saltar al contenido
    </a>

    <header class="border-b border-borde bg-superficie">
        <div class="mx-auto flex w-full max-w-contenido flex-wrap items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
            <p class="text-titulo-tarjeta font-bold text-texto">
                @auth
                    <a href="{{ url('/') }}" class="inline-flex min-h-11 items-center gap-2 no-underline focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-foco">
                        <span aria-hidden="true" class="flex size-8 items-center justify-center rounded-control bg-primario text-pequeno text-texto-invertido">GP</span>
                        {{ config('app.name') }}
                    </a>
                @else
                    <span class="inline-flex min-h-11 items-center gap-2">
                        <span aria-hidden="true" class="flex size-8 items-center justify-center rounded-control bg-primario text-pequeno text-texto-invertido">GP</span>
                        {{ config('app.name') }}
                    </span>
                @endauth
            </p>

            <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                @auth
                    {{-- Spec 002: persona con sesión, su rol y cierre de sesión (FR-005, FR-032). --}}
                    <div class="flex flex-wrap items-center gap-4">
                        <p class="flex flex-col text-end leading-tight">
                            <span class="font-semibold text-texto">{{ auth()->user()->name }}</span>
                            <span class="text-pequeno text-texto-secundario"><span class="sr-only">Rol: </span>{{ auth()->user()->rol->etiqueta() }}</span>
                        </p>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-formulario.boton variante="secundario">Cerrar sesión</x-formulario.boton>
                        </form>
                    </div>
                @endauth

                <x-ui.boton-tema />
            </div>
        </div>

        @auth
            {{-- Spec 002: menú según el rol (FR-032). Cada spec añade sus enlaces con @push('menu') y @can. --}}
            <nav aria-label="Principal" class="border-t border-borde">
                <ul class="mx-auto flex w-full max-w-contenido flex-wrap gap-x-6 px-4 sm:px-6 lg:px-8">
                    <li><x-ui.menu-enlace :href="url('/')" :activo="request()->is('/')">Inicio</x-ui.menu-enlace></li>
                    {{-- Spec 003: portafolio y entregables por fase (research D-19). --}}
                    @can('viewAny', App\Models\Proyecto::class)
                        <li><x-ui.menu-enlace :href="route('proyectos.index')" :activo="request()->routeIs('proyectos.*')">{{ auth()->user()->esSuperadmin() ? 'Portafolio' : 'Mis proyectos' }}</x-ui.menu-enlace></li>
                        {{-- Spec 012 (auditoría, H4 y H6): el cuadro de mando y la biblioteca, siempre a mano y no solo en sus pantallas. --}}
                        <li><x-ui.menu-enlace :href="route('cmi.index')" :activo="request()->routeIs('cmi.*')">Cuadro de mando</x-ui.menu-enlace></li>
                    @endcan
                    <li><x-ui.menu-enlace :href="route('cierre.biblioteca')" :activo="request()->routeIs('cierre.biblioteca')">Lecciones aprendidas</x-ui.menu-enlace></li>
                    @can('viewAny', App\Models\DefinicionEntregable::class)
                        <li><x-ui.menu-enlace :href="route('entregables.index')" :activo="request()->routeIs('entregables.*')">Entregables por fase</x-ui.menu-enlace></li>
                    @endcan
                    @can('viewAny', App\Models\User::class)
                        <li><x-ui.menu-enlace :href="route('usuarios.index')" :activo="request()->routeIs('usuarios.*')">Usuarios</x-ui.menu-enlace></li>
                    @endcan
                    @can('viewAny', App\Models\RegistroAuditoria::class)
                        <li><x-ui.menu-enlace :href="route('auditoria.index')" :activo="request()->routeIs('auditoria.*')">Bitácora</x-ui.menu-enlace></li>
                    @endcan
                    @stack('menu')
                    {{-- Spec 012 (auditoría, H10): ayuda y documentación desde cualquier pantalla. --}}
                    <li><x-ui.menu-enlace :href="route('demo.guia')" :activo="request()->routeIs('demo.guia')">Guía de uso</x-ui.menu-enlace></li>
                </ul>
            </nav>
        @endauth
    </header>

    @hasSection('progreso-ciclo')
        {{-- Hueco del indicador de progreso del ciclo de vida (spec 003): x-ui.progreso-fases. --}}
        <div class="border-b border-borde bg-superficie">
            <div class="mx-auto w-full max-w-contenido px-4 py-4 sm:px-6 lg:px-8">
                @yield('progreso-ciclo')
            </div>
        </div>
    @endif

    <main id="contenido" class="mx-auto flex w-full max-w-contenido flex-1 flex-col gap-bloque px-4 py-8 sm:px-6 lg:px-8">
        {{-- Zona de avisos (spec 002): los lectores de pantalla la anuncian sin mover el foco. --}}
        <div role="status" class="empty:hidden">@if (session('status'))<x-ui.alerta tipo="exito">{{ session('status') }}</x-ui.alerta>@endif</div>

        @yield('contenido')
    </main>
</body>
</html>

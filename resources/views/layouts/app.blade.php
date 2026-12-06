{{-- Layout base compartido (spec 001; la 002 añade usuario, menú por rol y avisos). Accesible: idioma, landmarks y foco visible. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    <a href="#contenido"
       class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:rounded focus:bg-white focus:px-4 focus:py-2 focus:outline focus:outline-2 focus:outline-blue-700">
        Saltar al contenido
    </a>

    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6">
            <p class="text-lg font-semibold text-slate-900">
                @auth
                    <a href="{{ url('/') }}" class="focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">{{ config('app.name') }}</a>
                @else
                    {{ config('app.name') }}
                @endauth
            </p>

            @auth
                {{-- Spec 002: persona con sesión, su rol y cierre de sesión (FR-005, FR-032). --}}
                <div class="flex flex-wrap items-center gap-3">
                    <p class="text-sm text-slate-800">
                        <span class="font-medium">{{ auth()->user()->name }}</span>
                        <span class="text-slate-700">· {{ auth()->user()->rol->etiqueta() }}</span>
                    </p>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-formulario.boton variante="secundario">Cerrar sesión</x-formulario.boton>
                    </form>
                </div>
            @endauth
        </div>

        @auth
            {{-- Spec 002: menú según el rol (FR-032). Cada spec añade sus enlaces con @can. --}}
            <nav aria-label="Principal" class="border-t border-slate-200">
                <ul class="mx-auto flex max-w-5xl flex-wrap gap-x-6 gap-y-2 px-4 py-2 sm:px-6">
                    <li><a href="{{ url('/') }}" @if (request()->is('/')) aria-current="page" @endif class="inline-flex min-h-11 items-center font-medium text-blue-800 underline-offset-2 hover:underline aria-[current=page]:underline focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Inicio</a></li>
                    @can('viewAny', App\Models\User::class)
                        <li><a href="{{ route('usuarios.index') }}" @if (request()->routeIs('usuarios.*')) aria-current="page" @endif class="inline-flex min-h-11 items-center font-medium text-blue-800 underline-offset-2 hover:underline aria-[current=page]:underline focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Usuarios</a></li>
                    @endcan
                    @can('viewAny', App\Models\RegistroAuditoria::class)
                        <li><a href="{{ route('auditoria.index') }}" @if (request()->routeIs('auditoria.*')) aria-current="page" @endif class="inline-flex min-h-11 items-center font-medium text-blue-800 underline-offset-2 hover:underline aria-[current=page]:underline focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Bitácora</a></li>
                    @endcan
                    @stack('menu')
                </ul>
            </nav>
        @endauth
    </header>

    <main id="contenido" class="mx-auto max-w-5xl px-4 py-8 sm:px-6">
        {{-- Zona de avisos (spec 002): los lectores de pantalla la anuncian sin mover el foco. --}}
        <div role="status" class="empty:hidden">@if (session('status'))<p class="mb-6 rounded-md border border-green-800 bg-green-50 p-4 font-medium text-green-900">{{ session('status') }}</p>@endif</div>

        @yield('contenido')
    </main>
</body>
</html>

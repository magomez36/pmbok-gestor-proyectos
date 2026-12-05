{{-- Layout base compartido (propiedad de la spec 001). Accesible: idioma, landmarks y foco visible. --}}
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
        <div class="mx-auto max-w-5xl px-4 py-4 sm:px-6">
            <p class="text-lg font-semibold text-slate-900">{{ config('app.name') }}</p>
        </div>
    </header>

    <main id="contenido" class="mx-auto max-w-5xl px-4 py-8 sm:px-6">
        @yield('contenido')
    </main>
</body>
</html>

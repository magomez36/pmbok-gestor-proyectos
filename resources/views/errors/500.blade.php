{{--
    500 en español (spec 002, caso límite "La bitácora no puede escribirse"). Página autónoma: no usa
    layouts.app porque su menú consulta el usuario en la base de datos, que puede ser justo lo que falla.
    El texto vale para cualquier spec: no afirma si el cambio se guardó o no.
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>No hemos podido completar la acción · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto max-w-5xl px-4 py-4 sm:px-6">
            <p class="text-lg font-semibold text-slate-900">{{ config('app.name') }}</p>
        </div>
    </header>

    <main id="contenido" class="mx-auto max-w-5xl px-4 py-8 sm:px-6">
        <div class="max-w-xl">
            <p class="text-sm font-semibold text-slate-700">Error 500</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">No hemos podido completar la acción</h1>
            <p class="mt-3 text-slate-800">
                Ha ocurrido un problema en el sistema. Vuelve atrás y comprueba si el cambio aparece; si no,
                inténtalo de nuevo en unos minutos. Si el problema continúa, avisa a la PMO.
            </p>
            <p class="mt-6">
                <a href="{{ url('/') }}" class="inline-flex min-h-11 items-center rounded-md bg-blue-700 px-4 py-2 font-semibold text-white hover:bg-blue-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                    Ir a la pantalla de inicio
                </a>
            </p>
        </div>
    </main>
</body>
</html>

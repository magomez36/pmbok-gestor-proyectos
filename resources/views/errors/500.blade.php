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
    @include('layouts.partes.esquema-color')
    <title>No hemos podido completar la acción · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-fondo font-sans text-cuerpo text-texto antialiased">
    <header class="border-b border-borde bg-superficie">
        <div class="mx-auto w-full max-w-contenido px-4 py-3 sm:px-6 lg:px-8">
            <p class="inline-flex min-h-11 items-center gap-2 text-titulo-tarjeta font-bold text-texto">
                <span aria-hidden="true" class="flex size-8 items-center justify-center rounded-control bg-primario text-pequeno text-texto-invertido">GP</span>
                {{ config('app.name') }}
            </p>
        </div>
    </header>

    <main id="contenido" class="mx-auto w-full max-w-contenido px-4 py-8 sm:px-6 lg:px-8">
        <div class="flex max-w-lectura flex-col gap-3">
            <p class="text-pequeno font-semibold text-texto-secundario">Error 500</p>
            <h1 class="text-titulo-pagina font-bold text-texto">No hemos podido completar la acción</h1>
            <p class="text-texto">
                Ha ocurrido un problema en el sistema. Vuelve atrás y comprueba si el cambio aparece; si no,
                inténtalo de nuevo en unos minutos. Si el problema continúa, avisa a la PMO.
            </p>
            <p class="mt-3">
                <x-formulario.boton :href="url('/')">Ir a la pantalla de inicio</x-formulario.boton>
            </p>
        </div>
    </main>
</body>
</html>

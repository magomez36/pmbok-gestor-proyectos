{{--
    Encabezado de página (docs/sistema-de-diseno.md → "Encabezado de página"): migas opcionales, el único <h1>,
    una descripción opcional y las acciones de la página (p. ej. "Nuevo usuario") alineadas a la derecha.
    id: id del <h1>, para nombrar un formulario con aria-labelledby.
    Uso:
    <x-ui.encabezado-pagina titulo="Usuarios" descripcion="Cuentas y roles." :migas="[['Inicio', url('/')], ['Usuarios']]">
        <x-slot:acciones><x-formulario.boton :href="route('usuarios.create')">Nuevo usuario</x-formulario.boton></x-slot:acciones>
    </x-ui.encabezado-pagina>
--}}
@props(['titulo', 'descripcion' => null, 'migas' => null, 'id' => null])

<div {{ $attributes->merge(['class' => 'flex flex-col gap-3']) }}>
    @if ($migas)
        <x-ui.migas :items="$migas" />
    @endif

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex max-w-lectura flex-col gap-2">
            <h1 @if ($id) id="{{ $id }}" @endif class="text-titulo-pagina font-bold text-texto">{{ $titulo }}</h1>
            @if ($descripcion)
                <p class="text-texto-secundario">{{ $descripcion }}</p>
            @endif
        </div>

        @isset($acciones)
            <div class="flex flex-wrap items-center gap-3">{{ $acciones }}</div>
        @endisset
    </div>
</div>

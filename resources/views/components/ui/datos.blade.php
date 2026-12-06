{{--
    Lista de datos clave-valor (docs/sistema-de-diseno.md → "Datos"): fichas, detalles y metadatos.
    Escribe dentro pares <dt>/<dd>; el componente los alinea en dos columnas (una sola en pantallas estrechas).
    Uso: <x-ui.datos><dt>Versión</dt><dd>{{ $version }}</dd></x-ui.datos>
--}}
<dl {{ $attributes->merge(['class' => 'grid grid-cols-1 gap-x-6 gap-y-2 text-texto sm:grid-cols-[max-content_1fr] [&>dt]:font-semibold [&>dd]:mb-2 sm:[&>dd]:mb-0']) }}>
    {{ $slot }}
</dl>

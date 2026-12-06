{{--
    Tabla de datos (docs/sistema-de-diseno.md → "Tabla"; Modern Web Guidance "responsive-table").
    - titulo: el <caption> visible (cuántos elementos hay, cómo están ordenados, si hay filtros).
    - cabecera: la fila de <th scope="col">. Cada fila del cuerpo empieza por un <th scope="row"> con lo que la identifica.
    - vacia: si es true se pinta el slot "vacio" (normalmente un x-ui.estado-vacio) en lugar de la tabla.
    El contenedor es una región con nombre y enfocable: con teclado se puede desplazar en horizontal en pantallas estrechas.
    Las celdas reciben el estilo del componente: no les pongas clases de color ni de relleno. Un enlace que sea hijo directo
    de una celda (p. ej. "Editar") recibe un área de pulsación de 44 px alineada con el texto de la fila.
    Uso:
    <x-ui.tabla id="usuarios" :titulo="$total.' usuarios'" :vacia="$usuarios->isEmpty()">
        <x-slot:cabecera><th scope="col">Nombre</th><th scope="col">Rol</th></x-slot:cabecera>
        @foreach ($usuarios as $u) <tr><th scope="row">{{ $u->name }}</th><td>…</td></tr> @endforeach
        <x-slot:vacio><x-ui.estado-vacio titulo="Todavía no hay usuarios">…</x-ui.estado-vacio></x-slot:vacio>
    </x-ui.tabla>
--}}
@props(['titulo', 'id' => 'tabla', 'vacia' => false])

@if ($vacia && isset($vacio))
    {{ $vacio }}
@else
    <div role="region" tabindex="0" aria-labelledby="{{ $id }}-titulo"
         {{ $attributes->merge(['class' => 'relative overflow-x-auto rounded-tarjeta border border-borde bg-superficie shadow-tarjeta focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-foco']) }}>
        <table class="w-full border-collapse text-start text-pequeno
                      [&_th]:px-4 [&_th]:py-3 [&_th]:text-start [&_th]:align-top [&_td]:px-4 [&_td]:py-3 [&_td]:align-top
                      [&_thead_th]:whitespace-nowrap [&_thead_th]:font-semibold [&_tbody_th]:font-medium
                      [&_tbody_tr]:border-t [&_tbody_tr]:border-borde [&_tbody_tr:hover]:bg-fondo [&_tbody_tr]:transicion-suave
                      [&_td>a]:-my-3 [&_td>a]:inline-flex [&_td>a]:min-h-11 [&_td>a]:items-center [&_td>a]:whitespace-nowrap">
            <caption id="{{ $id }}-titulo" class="px-4 py-3 text-start text-pequeno text-texto-secundario">{{ $titulo }}</caption>
            @isset($cabecera)
                <thead class="bg-superficie-alterna bg-linear-to-b/srgb from-superficie-alterna to-superficie text-texto">
                    <tr>{{ $cabecera }}</tr>
                </thead>
            @endisset
            <tbody class="text-texto">
                {{ $slot }}
            </tbody>
        </table>
    </div>
@endif

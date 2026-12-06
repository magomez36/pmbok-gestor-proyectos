{{--
    Migas de pan (docs/sistema-de-diseno.md → "Migas de pan"; Modern Web Guidance "breadcrumbs").
    $items: lista de [texto, url]. El último es la página actual: sigue siendo enlace, con aria-current="page"
    (si no tiene url, apunta a la actual). El separador "/" lo pone el CSS y no lo leen los lectores de pantalla.
    Uso: <x-ui.migas :items="[['Usuarios', route('usuarios.index')], ['Nuevo usuario']]" />
--}}
@props(['items' => [], 'etiqueta' => 'Migas de pan'])

<nav aria-label="{{ $etiqueta }}" {{ $attributes->merge(['class' => 'migas text-pequeno']) }}>
    <ol class="flex flex-wrap items-center gap-2">
        @foreach ($items as $item)
            @php([$texto, $url] = [$item[0], $item[1] ?? null])
            <li class="flex items-center">
                @if ($loop->last)
                    <a href="{{ $url ?? url()->current() }}" aria-current="page" class="font-semibold text-texto no-underline hover:underline focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-foco">{{ $texto }}</a>
                @else
                    <a href="{{ $url }}" class="text-enlace underline underline-offset-2 hover:decoration-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-foco">{{ $texto }}</a>
                @endif
            </li>
        @endforeach
    </ol>
</nav>

{{--
    Paginación (docs/sistema-de-diseno.md → "Paginación"). Recibe un LengthAwarePaginator (->paginate()).
    Conserva los filtros si el controlador usa ->withQueryString(). No pinta nada si hay una sola página.
    Muestra la primera, la última y las vecinas de la actual; la página actual lleva aria-current="page".
    etiqueta: nombre de la región de navegación ("Paginación"); cámbialo si hay dos paginaciones en la página.
    Uso: <x-ui.paginacion :paginador="$usuarios" />
--}}
@props(['paginador', 'etiqueta' => 'Paginación'])

@if ($paginador->hasPages())
    @php
        $actual = $paginador->currentPage();
        $ultima = $paginador->lastPage();
        $paginas = collect([1, $actual - 1, $actual, $actual + 1, $ultima])
            ->filter(fn (int $n) => $n >= 1 && $n <= $ultima)->unique()->sort()->values();
        $base = 'inline-flex min-h-11 min-w-11 items-center justify-center rounded-control px-3 font-medium focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-foco focus-visible:shadow-halo transicion-suave';
        $enlace = $base.' border border-borde-control bg-superficie text-enlace underline underline-offset-2 hover:bg-superficie-alterna';
        $inactivo = $base.' border border-borde bg-fondo text-texto-secundario';
    @endphp

    <nav aria-label="{{ $etiqueta }}" {{ $attributes->merge(['class' => 'mt-4 flex flex-wrap items-center justify-between gap-4']) }}>
        <p class="text-pequeno text-texto-secundario">
            Página {{ $actual }} de {{ $ultima }} · del {{ $paginador->firstItem() }} al {{ $paginador->lastItem() }} de {{ $paginador->total() }}
        </p>

        <ul class="flex flex-wrap items-center gap-1">
            <li>
                @if ($paginador->onFirstPage())
                    <span class="{{ $inactivo }}" aria-disabled="true">Anterior</span>
                @else
                    <a href="{{ $paginador->previousPageUrl() }}" rel="prev" class="{{ $enlace }}">Anterior</a>
                @endif
            </li>

            @foreach ($paginas as $pagina)
                @if (! $loop->first && $pagina > $paginas[$loop->index - 1] + 1)
                    <li aria-hidden="true" class="px-1 text-texto-secundario">…</li>
                @endif
                <li>
                    @if ($pagina === $actual)
                        <a href="{{ $paginador->url($pagina) }}" aria-current="page" aria-label="Página {{ $pagina }}"
                           class="{{ $base }} border-2 border-primario bg-primario text-texto-invertido no-underline">{{ $pagina }}</a>
                    @else
                        <a href="{{ $paginador->url($pagina) }}" aria-label="Página {{ $pagina }}" class="{{ $enlace }}">{{ $pagina }}</a>
                    @endif
                </li>
            @endforeach

            <li>
                @if ($paginador->hasMorePages())
                    <a href="{{ $paginador->nextPageUrl() }}" rel="next" class="{{ $enlace }}">Siguiente</a>
                @else
                    <span class="{{ $inactivo }}" aria-disabled="true">Siguiente</span>
                @endif
            </li>
        </ul>
    </nav>
@endif

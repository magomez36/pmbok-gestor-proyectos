{{--
    Enlace del menú principal (docs/sistema-de-diseno.md → "Layout"). El activo lleva aria-current="page", texto en negrita
    y una barra inferior (no solo color). Cada spec añade los suyos al menú con @push('menu') y @can:
    @push('menu')
        @can('viewAny', App\Models\Proyecto::class)
            <li><x-ui.menu-enlace :href="route('portafolio.index')" :activo="request()->routeIs('portafolio.*')">Portafolio</x-ui.menu-enlace></li>
        @endcan
    @endpush
--}}
@props(['href', 'activo' => false])

<a href="{{ $href }}" @if ($activo) aria-current="page" @endif
   {{ $attributes->merge(['class' => 'inline-flex min-h-11 items-center border-b-4 px-1 pt-1 transicion-suave focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-foco '.($activo ? 'border-primario [border-image:linear-gradient(90deg,var(--color-primario),var(--color-informacion))_1] font-bold text-texto' : 'border-transparent font-medium text-enlace hover:border-borde-control')]) }}>{{ $slot }}</a>

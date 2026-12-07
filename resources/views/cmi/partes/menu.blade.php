{{-- Enlace del menú principal en las pantallas del cuadro de mando (spec 005, research D-12). --}}
@push('menu')
    <li><x-ui.menu-enlace :href="route('cmi.index')" :activo="request()->routeIs('cmi.*')">Cuadro de mando</x-ui.menu-enlace></li>
@endpush

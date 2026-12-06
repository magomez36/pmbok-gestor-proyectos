{{-- Vista solo para tests (spec 002): comprueba que un @can falso no se registra como acceso denegado. --}}
@can('prueba.prohibida')
    con permiso
@else
    sin permiso
@endcan

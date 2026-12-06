{{-- 404 en español; no revela si el recurso existe (spec 002, research D-01). --}}
@include('errors.pagina', [
    'codigo' => 404,
    'titulo' => 'Página no encontrada',
    'mensaje' => 'La página que buscas no existe o no tienes acceso a ella.',
    'enlace' => url('/'),
    'textoEnlace' => 'Ir a la pantalla de inicio',
])

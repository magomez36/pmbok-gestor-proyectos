{{-- 403 en español con el mensaje de la Policy (spec 002, FR-022). --}}
@include('errors.pagina', [
    'codigo' => 403,
    'titulo' => 'Acceso denegado',
    'mensaje' => __($exception->getMessage() ?: 'This action is unauthorized.'),
    'enlace' => url('/'),
    'textoEnlace' => 'Ir a la pantalla de inicio',
])

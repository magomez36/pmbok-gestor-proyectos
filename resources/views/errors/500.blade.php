{{-- 500 en español (spec 002, caso límite "La bitácora no puede escribirse"): sin detalles técnicos. --}}
@include('errors.pagina', [
    'codigo' => 500,
    'titulo' => 'No hemos podido completar la acción',
    'mensaje' => 'Ha ocurrido un problema en el sistema. No se ha guardado ningún cambio de esta acción: vuelve atrás e inténtalo de nuevo en unos minutos. Si el problema continúa, avisa a la PMO.',
    'enlace' => url('/'),
    'textoEnlace' => 'Ir a la pantalla de inicio',
])

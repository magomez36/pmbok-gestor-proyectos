{{-- 419 en español: la sesión caducó al enviar un formulario (spec 002, research D-17). --}}
@include('errors.pagina', [
    'codigo' => 419,
    'titulo' => 'Tu sesión ha caducado',
    'mensaje' => 'Por seguridad, la página llevaba demasiado tiempo abierta y no hemos podido guardar lo que enviaste. Vuelve a iniciar sesión (o recarga el formulario si sigues dentro) e inténtalo de nuevo.',
    'enlace' => route('login'),
    'textoEnlace' => 'Volver a iniciar sesión',
])

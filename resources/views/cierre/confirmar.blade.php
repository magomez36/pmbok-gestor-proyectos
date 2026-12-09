{{-- Confirmación del cierre del proyecto (spec 009, FR-011): es definitivo. --}}
@extends('cierre.partes.pagina', [
    'titulo' => 'Cerrar el proyecto',
    'migas' => [['Aprobación del cierre', route('cierre.aprobacion.show', $proyecto)]],
    'impedimento' => null,
])

@section('cierre')
    <x-ui.confirmacion
        :titulo="'¿Cerrar el proyecto '.$proyecto->nombre.'?'"
        :action="route('cierre.aprobacion.store', [$proyecto, ...$datos])"
        :cancelar="route('cierre.aprobacion.show', $proyecto)"
        confirmar="Sí, cerrar el proyecto"
        id="cerrar">
        <ul>
            <li>El cierre es definitivo: el proyecto quedará archivado en solo lectura y nadie podrá modificarlo.</li>
            <li>
                Se registrará la aprobación de {{ $aprobacion->nombre }} ({{ $aprobacion->rol }}) del
                <x-ui.fecha :valor="$aprobacion->fecha" formato="fecha" />, con este comentario: «{{ $aprobacion->comentario }}».
            </li>
            <li>Sus lecciones aprendidas consolidadas pasarán a la biblioteca del portafolio.</li>
        </ul>
    </x-ui.confirmacion>
@endsection

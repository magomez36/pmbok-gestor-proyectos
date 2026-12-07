{{--
    Indicador de progreso del ciclo de vida de un proyecto (spec 003, research D-20; contracts/motor-fases.md).
    Toda pantalla de un proyecto, de cualquier spec, lo incluye así:
        @section('progreso-ciclo') @include('portafolio.partes.progreso-ciclo', ['proyecto' => $proyecto]) @endsection
--}}
@inject('motor', App\Services\Portafolio\Fases\MotorFases::class)
<x-ui.progreso-fases :titulo="'Ciclo de vida de '.$proyecto->descripcionCorta()" :pasos="$motor->pasosDelIndicador($proyecto)" />

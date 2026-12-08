{{-- Proyectos abiertos por color (spec 005, FR-009, FR-016), dentro de x-ui.indicadores. resumen: App\Services\Cmi\ResumenCmi. --}}
@foreach (App\Services\Cmi\Semaforo::cases() as $color)
    <x-ui.indicador :etiqueta="'En '.mb_strtolower($color->etiqueta())" :valor="$resumen->porSalud[$color->value]">
        <x-ui.semaforo :estado="$color->value">{{ ucfirst($color->situacion()) }}</x-ui.semaforo>
    </x-ui.indicador>
@endforeach

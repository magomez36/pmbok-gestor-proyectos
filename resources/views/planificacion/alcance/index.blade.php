{{-- Alcance desglosado: EDT/WBS o backlog (spec 006, historia 2; FR-009; contracts/rutas-http.md → alcance). --}}
@extends('planificacion.partes.pagina', [
    'titulo' => 'Alcance',
    'descripcion' => 'Desglose del alcance en una estructura de desglose del trabajo (EDT/WBS) o en un backlog priorizado, según el enfoque de desarrollo.',
    'actual' => 'alcance',
])

@section('acciones')
    @if ($editable && $plan !== null && $total > 0)
        <x-formulario.boton :href="route('planificacion.alcance.create', $proyecto)">Crear un elemento</x-formulario.boton>
    @endif
@endsection

@section('planificacion')
    @if ($plan === null)
        <x-ui.estado-vacio titulo="Elige antes el enfoque de desarrollo.">
            El enfoque decide cómo se desglosa el alcance: una EDT en el predictivo, un backlog en el ágil o ambos en el híbrido.
            <x-slot:acciones>
                <x-formulario.boton variante="secundario" :href="route('planificacion.enfoque.edit', $proyecto)">Ir al enfoque de desarrollo</x-formulario.boton>
            </x-slot:acciones>
        </x-ui.estado-vacio>
    @elseif ($total === 0)
        <x-ui.estado-vacio titulo="Todavía no hay elementos del alcance.">
            {{ $plan->enfoque === App\Models\Enums\EnfoqueDesarrollo::Agil
                ? 'Empieza por las épicas y descompón cada una en historias de usuario con su estimación en puntos.'
                : 'Empieza por los entregables principales y descompón cada uno en paquetes de trabajo.' }}
            @if ($editable)
                <x-slot:acciones>
                    <x-formulario.boton :href="route('planificacion.alcance.create', $proyecto)">Crear el primer elemento</x-formulario.boton>
                </x-slot:acciones>
            @endif
        </x-ui.estado-vacio>
    @else
        <section aria-labelledby="titulo-arbol" class="flex flex-col gap-3">
            <h2 id="titulo-arbol" class="text-titulo-seccion font-semibold text-texto">
                {{ $plan->enfoque === App\Models\Enums\EnfoqueDesarrollo::Agil ? 'Backlog' : 'Estructura de desglose del trabajo' }}
            </h2>
            <p class="text-texto-secundario">
                {{ App\Services\Planificacion\EntregablesPlanificacion::plural($total, 'elemento del alcance', 'elementos del alcance') }}, enfoque {{ mb_strtolower($plan->enfoque->etiqueta()) }}.
                Cada nivel está dentro del anterior; los hermanos siguen su orden{{ $plan->enfoque === App\Models\Enums\EnfoqueDesarrollo::Agil ? ' de prioridad' : '' }}.
            </p>
            <x-ui.tarjeta>
                <ul class="flex flex-col gap-3" role="list">
                    @foreach ($arbol as $nodo)
                        @include('planificacion.alcance._nodo', ['nodo' => $nodo])
                    @endforeach
                </ul>
            </x-ui.tarjeta>
        </section>
    @endif
@endsection

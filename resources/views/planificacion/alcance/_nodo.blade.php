{{--
    Un elemento del árbol del alcance con sus hijos (spec 006, FR-009; research D-12). Listas anidadas: el lector de
    pantalla anuncia el nivel de la lista y el número de elementos; el nivel y el tipo también van en texto.
    $nodo: ['elemento' => ElementoAlcance, 'hijos' => [...], 'puntos' => int|null].
--}}
@php
    $e = $nodo['elemento'];
    $admite = App\Services\Planificacion\ArbolAlcance::admiteHijos($e->tipo) && $e->nivel < App\Services\Planificacion\ArbolAlcance::NIVEL_MAXIMO;
@endphp
<li class="flex flex-col gap-2">
    <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
        <span class="font-mono text-texto-secundario">{{ $e->codigo }}</span>
        <span class="font-semibold text-texto">{{ $e->nombre }}</span>
        <x-ui.insignia>{{ $e->tipo->etiqueta() }}</x-ui.insignia>
        <span class="text-pequeno text-texto-secundario">Nivel {{ $e->nivel }}</span>
        @if ($e->tipo === App\Models\Enums\TipoElementoAlcance::Historia && $e->estimacion_puntos !== null)
            <span class="text-pequeno text-texto-secundario">{{ App\Services\Planificacion\EntregablesPlanificacion::plural($e->estimacion_puntos, 'punto', 'puntos') }}</span>
        @elseif ($e->tipo !== App\Models\Enums\TipoElementoAlcance::Historia && $nodo['puntos'] !== null)
            <span class="text-pequeno text-texto-secundario">{{ App\Services\Planificacion\EntregablesPlanificacion::plural($nodo['puntos'], 'punto', 'puntos') }} en total</span>
        @endif
        @if (in_array($e->id, $noEncajan, true))
            <x-ui.insignia tipo="advertencia">No encaja con el enfoque {{ mb_strtolower($plan->enfoque->etiqueta()) }}</x-ui.insignia>
        @endif
        @if ($editable)
            <x-ui.enlace :href="route('planificacion.alcance.edit', [$proyecto, $e->id])">Editar<span class="sr-only"> {{ $e->codigo }} {{ $e->nombre }}</span></x-ui.enlace>
            @if ($admite)
                <x-ui.enlace :href="route('planificacion.alcance.create', $proyecto).'?padre='.$e->id">Añadir dentro<span class="sr-only"> de {{ $e->codigo }} {{ $e->nombre }}</span></x-ui.enlace>
            @endif
        @endif
    </div>
    @if ($e->descripcion)
        <p class="max-w-lectura text-pequeno text-texto-secundario">{{ $e->descripcion }}</p>
    @endif
    @if ($e->criterios_aceptacion !== [])
        <p class="text-pequeno text-texto-secundario">Criterios de aceptación: {{ implode(' · ', $e->criterios_aceptacion) }}</p>
    @endif
    @if ($nodo['hijos'] !== [])
        <ul class="flex flex-col gap-3 border-s-2 border-borde ps-5" role="list">
            @foreach ($nodo['hijos'] as $hijo)
                @include('planificacion.alcance._nodo', ['nodo' => $hijo])
            @endforeach
        </ul>
    @endif
</li>

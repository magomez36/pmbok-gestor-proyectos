{{--
    Accesos del proyecto (spec 003; punto de extensión de las specs de fase, CMI y seguimiento: docs/contratos.md §8).
    $accesos: los bloques que pintan los parciales "{area}.partes.enlaces-proyecto" (App\Services\Portafolio\EnlacesDelProyecto),
    cada uno con sus x-ui.acceso-rapido. Sin ninguno, la sección no se muestra.
--}}
@if ($accesos !== [])
    <section aria-labelledby="titulo-accesos-proyecto" class="flex flex-col gap-4">
        <h2 id="titulo-accesos-proyecto" class="text-titulo-seccion font-semibold text-texto">Accesos del proyecto</h2>
        <x-ui.accesos-rapidos>
            @foreach ($accesos as $bloque)
                {{ $bloque }}
            @endforeach
        </x-ui.accesos-rapidos>
    </section>
@endif

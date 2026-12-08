{{-- Criterios de calidad y de aceptación (spec 006, historia 8; FR-024; contracts/rutas-http.md → criterios). --}}
@extends('planificacion.partes.pagina', [
    'titulo' => 'Calidad y aceptación',
    'descripcion' => 'Qué se mide para saber que el proyecto tiene la calidad esperada y qué condiciones deben cumplir los entregables para aceptarse. El informe de cierre los compara con el resultado.',
    'actual' => 'criterios',
])

@section('planificacion')
    @if ($plan === null)
        <x-ui.estado-vacio titulo="Elige antes el enfoque de desarrollo.">
            Los criterios forman parte del plan del proyecto, que se crea al elegir el enfoque.
            <x-slot:acciones>
                <x-formulario.boton variante="secundario" :href="route('planificacion.enfoque.edit', $proyecto)">Ir al enfoque de desarrollo</x-formulario.boton>
            </x-slot:acciones>
        </x-ui.estado-vacio>
    @else
        @foreach (['calidad' => ['Criterios de calidad', 'criterio de calidad'], 'aceptacion' => ['Criterios de aceptación', 'criterio de aceptación']] as $tipo => [$titulo, $singular])
            @php($lista = $plan->{App\Services\Planificacion\PlanService::TIPOS[$tipo]} ?? [])
            <section aria-labelledby="titulo-{{ $tipo }}" class="flex flex-col gap-3">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <h2 id="titulo-{{ $tipo }}" class="text-titulo-seccion font-semibold text-texto">{{ $titulo }}</h2>
                    @if ($editable)
                        <x-formulario.boton variante="secundario" :href="route('planificacion.criterios.create', [$proyecto, $tipo])">Añadir un {{ $singular }}</x-formulario.boton>
                    @endif
                </div>
                <x-ui.tabla :id="'criterios-'.$tipo" :vacia="$lista === []" :titulo="App\Services\Planificacion\EntregablesPlanificacion::plural(count($lista), 'criterio', 'criterios')">
                    <x-slot:cabecera>
                        <th scope="col">Descripción</th>
                        @if ($tipo === 'calidad')
                            <th scope="col">Métrica</th>
                            <th scope="col">Objetivo</th>
                        @endif
                        @if ($editable)
                            <th scope="col"><span class="sr-only">Acciones</span></th>
                        @endif
                    </x-slot:cabecera>

                    @foreach ($lista as $indice => $criterio)
                        <tr>
                            <th scope="row">{{ $criterio['descripcion'] }}</th>
                            @if ($tipo === 'calidad')
                                <td>{{ $criterio['metrica'] }}</td>
                                <td>{{ $criterio['objetivo'] }}</td>
                            @endif
                            @if ($editable)
                                <td><x-ui.enlace :href="route('planificacion.criterios.edit', [$proyecto, $tipo, $indice])">Editar<span class="sr-only"> {{ $criterio['descripcion'] }}</span></x-ui.enlace></td>
                            @endif
                        </tr>
                    @endforeach

                    <x-slot:vacio>
                        <x-ui.estado-vacio :titulo="'Todavía no hay '.mb_strtolower($titulo).'.'">
                            {{ $tipo === 'calidad' ? 'Define qué se mide (por ejemplo, la disponibilidad), con qué métrica y qué objetivo debe alcanzar.' : 'Define las condiciones generales para que el cliente acepte un entregable.' }}
                        </x-ui.estado-vacio>
                    </x-slot:vacio>
                </x-ui.tabla>
            </section>
        @endforeach
    @endif
@endsection

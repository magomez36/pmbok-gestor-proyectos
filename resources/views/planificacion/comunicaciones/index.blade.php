{{-- Plan de comunicaciones (spec 006, historia 7; FR-023; contracts/rutas-http.md → comunicaciones). --}}
@extends('planificacion.partes.pagina', [
    'titulo' => 'Plan de comunicaciones',
    'descripcion' => 'Qué información se comunica, a qué interesados, cómo, cada cuánto, en qué formato y quién del equipo se encarga.',
    'actual' => 'comunicaciones',
])

@section('acciones')
    @if ($editable && $comunicaciones->isNotEmpty())
        <x-formulario.boton :href="route('planificacion.comunicaciones.create', $proyecto)">Registrar una comunicación</x-formulario.boton>
    @endif
@endsection

@section('planificacion')
    @if ($audiencias === [] && $comunicaciones->isEmpty())
        <x-ui.estado-vacio titulo="Todavía no hay interesados registrados.">
            La audiencia de cada comunicación son interesados del proyecto: regístralos antes en la fase de Inicio.
            <x-slot:acciones>
                <x-formulario.boton variante="secundario" :href="route('inicio.interesados.index', $proyecto)">Ir al registro de interesados</x-formulario.boton>
            </x-slot:acciones>
        </x-ui.estado-vacio>
    @else
        <x-ui.tabla id="comunicaciones" :vacia="$comunicaciones->isEmpty()"
            :titulo="App\Services\Planificacion\EntregablesPlanificacion::plural($comunicaciones->count(), 'comunicación', 'comunicaciones').' del plan'">
            <x-slot:cabecera>
                <th scope="col">Información</th>
                <th scope="col">Audiencia</th>
                <th scope="col">Método</th>
                <th scope="col">Frecuencia</th>
                <th scope="col">Formato</th>
                <th scope="col">Responsable</th>
                @if ($editable)
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                @endif
            </x-slot:cabecera>

            @foreach ($comunicaciones as $comunicacion)
                <tr>
                    <th scope="row">{{ $comunicacion->informacion }}</th>
                    <td>{{ collect($comunicacion->interesado_ids)->map(fn ($id) => $audiencias[$id] ?? null)->filter()->implode(', ') }}</td>
                    <td>{{ $comunicacion->metodo }}</td>
                    <td>{{ $comunicacion->frecuencia }}</td>
                    <td>{{ $comunicacion->formato }}</td>
                    <td>{{ $miembros[$comunicacion->responsable_miembro_id] ?? '—' }}</td>
                    @if ($editable)
                        <td><x-ui.enlace :href="route('planificacion.comunicaciones.edit', [$proyecto, $comunicacion->id])">Editar<span class="sr-only"> {{ $comunicacion->informacion }}</span></x-ui.enlace></td>
                    @endif
                </tr>
            @endforeach

            <x-slot:vacio>
                <x-ui.estado-vacio titulo="Todavía no hay comunicaciones en el plan.">
                    Define cómo vas a mantener informados a los interesados: informes de avance, revisiones de hitos, reuniones…
                    @if ($editable)
                        <x-slot:acciones>
                            <x-formulario.boton :href="route('planificacion.comunicaciones.create', $proyecto)">Registrar la primera comunicación</x-formulario.boton>
                        </x-slot:acciones>
                    @endif
                </x-ui.estado-vacio>
            </x-slot:vacio>
        </x-ui.tabla>
    @endif
@endsection

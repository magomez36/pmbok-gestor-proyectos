{{--
    Matriz RACI (spec 006, historia 5; FR-019; research D-15): tabla con los elementos de primer nivel en filas y el
    equipo en columnas. Cada celda dice el rol con su letra y su nombre; la última columna, qué le falta a la fila.
--}}
@extends('planificacion.partes.pagina', [
    'titulo' => 'Matriz RACI',
    'descripcion' => 'Quién es responsable, quién aprueba, a quién se consulta y a quién se informa de cada entregable o épica de primer nivel.',
    'actual' => 'raci',
])

@php
    use App\Models\Enums\RolRaci;
    use App\Services\Planificacion\EntregablesPlanificacion as E;
    $incompletas = collect($filas)->whereNotNull('faltante')->count();
    $leyenda = [
        RolRaci::Responsable->value => 'hace el trabajo.',
        RolRaci::Aprobador->value => 'rinde cuentas y aprueba el resultado; solo uno por elemento.',
        RolRaci::Consultado->value => 'aporta su opinión antes de decidir.',
        RolRaci::Informado->value => 'recibe información del avance.',
    ];
@endphp

@section('planificacion')
    @if ($filas === [] || $miembros->isEmpty())
        <x-ui.estado-vacio titulo="La matriz RACI necesita elementos de primer nivel en el alcance y miembros en el equipo.">
            Crea los entregables o épicas de primer nivel en el alcance y registra al equipo; después asigna aquí sus roles.
            <x-slot:acciones>
                <x-formulario.boton variante="secundario" :href="route('planificacion.alcance.index', $proyecto)">Ir al alcance</x-formulario.boton>
                <x-formulario.boton variante="secundario" :href="route('planificacion.equipo.index', $proyecto)">Ir al equipo</x-formulario.boton>
            </x-slot:acciones>
        </x-ui.estado-vacio>
    @else
        <x-ui.tarjeta titulo="Roles" id="titulo-leyenda">
            <x-ui.datos>
                @foreach ($leyenda as $letra => $texto)
                    <dt>{{ $letra }} · {{ RolRaci::from($letra)->etiqueta() }}</dt>
                    <dd>{{ RolRaci::from($letra)->etiqueta() }}: {{ $texto }}</dd>
                @endforeach
            </x-ui.datos>
        </x-ui.tarjeta>

        <x-ui.tabla id="raci"
            :titulo="E::plural(count($filas), 'elemento de primer nivel', 'elementos de primer nivel').' y '.E::plural($miembros->count(), 'miembro del equipo', 'miembros del equipo').'; '.($incompletas === 0 ? 'todas las filas completas' : E::plural($incompletas, 'fila incompleta', 'filas incompletas'))">
            <x-slot:cabecera>
                <th scope="col">Elemento</th>
                @foreach ($miembros as $miembro)
                    <th scope="col">{{ $miembro->nombre }}<br><span class="font-normal">{{ $miembro->rol }}</span></th>
                @endforeach
                <th scope="col">Estado</th>
                @if ($editable)
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                @endif
            </x-slot:cabecera>

            @foreach ($filas as $fila)
                <tr>
                    <th scope="row">{{ $fila['elemento']->codigo }} {{ $fila['elemento']->nombre }}</th>
                    @foreach ($miembros as $miembro)
                        @php($rol = $fila['roles'][$miembro->id] ?? null)
                        <td>
                            @if ($rol)
                                {{ $rol->value }} · {{ $rol->etiqueta() }}
                            @else
                                <span aria-hidden="true">—</span><span class="sr-only">Sin rol</span>
                            @endif
                        </td>
                    @endforeach
                    <td>
                        <x-ui.insignia :tipo="$fila['faltante'] === null ? 'exito' : 'advertencia'">{{ $fila['faltante'] === null ? 'Completa' : ucfirst($fila['faltante']) }}</x-ui.insignia>
                    </td>
                    @if ($editable)
                        <td><x-ui.enlace :href="route('planificacion.raci.edit', [$proyecto, $fila['elemento']->id])">Editar roles<span class="sr-only"> de {{ $fila['elemento']->codigo }} {{ $fila['elemento']->nombre }}</span></x-ui.enlace></td>
                    @endif
                </tr>
            @endforeach
        </x-ui.tabla>
    @endif
@endsection

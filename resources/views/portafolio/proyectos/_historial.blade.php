{{-- Historial de fases de un proyecto, de solo lectura (spec 003, FR-021, FR-024; data-model.md → proyectos.transiciones[]). --}}
@php
    $transiciones = array_reverse($proyecto->transiciones);
@endphp

<x-ui.tarjeta titulo="Historial de fases" id="titulo-historial">
    <x-ui.tabla id="historial-fases" :vacia="$transiciones === []"
        :titulo="count($transiciones).' '.(count($transiciones) === 1 ? 'cambio de fase' : 'cambios de fase').', del más reciente al más antiguo'">
        <x-slot:cabecera>
            <th scope="col">Cambio</th>
            <th scope="col">Aprobación</th>
            <th scope="col">Comentario o motivo</th>
            <th scope="col">Registrado por</th>
            <th scope="col">Cuándo</th>
        </x-slot:cabecera>

        @foreach ($transiciones as $transicion)
            @php
                $tipo = App\Models\Enums\TipoTransicion::from($transicion['tipo']);
                $desde = App\Models\Enums\Fase::from($transicion['desde']);
                $hacia = $transicion['hacia'] ? App\Models\Enums\Fase::from($transicion['hacia']) : null;
            @endphp
            <tr>
                <th scope="row">
                    {{ $tipo->etiqueta() }}
                    <span class="block font-normal text-texto-secundario">{{ $desde->etiqueta() }}{{ $hacia ? ' → '.$hacia->etiqueta() : '' }}</span>
                </th>
                <td>
                    @if ($transicion['aprobacion'])
                        {{ $transicion['aprobacion']['nombre'] }} ({{ $transicion['aprobacion']['rol'] }})
                        <span class="block"><x-ui.fecha :valor="Carbon\CarbonImmutable::parse($transicion['aprobacion']['fecha'], App\Support\Fechas::zona())" formato="fecha" /></span>
                    @else
                        Sin aprobación
                    @endif
                </td>
                <td>{{ $transicion['comentario'] }}</td>
                <td>{{ $transicion['registrada_por']['nombre'] }}</td>
                <td><x-ui.fecha :valor="Carbon\CarbonImmutable::parse($transicion['registrada_en'])" /></td>
            </tr>
        @endforeach

        <x-slot:vacio>
            <x-ui.estado-vacio titulo="Todavía no hay cambios de fase.">
                Cuando el gerente registre el paso a la fase siguiente, quedará aquí con su aprobación.
            </x-ui.estado-vacio>
        </x-slot:vacio>
    </x-ui.tabla>
</x-ui.tarjeta>

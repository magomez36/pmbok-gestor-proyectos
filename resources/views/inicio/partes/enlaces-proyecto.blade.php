{{--
    Accesos de la fase de Inicio en el detalle del proyecto (spec 004, FR-020; research D-15; docs/contratos.md §8):
    el acta de constitución y el registro de interesados, con su estado. Los ven quienes pueden ver el proyecto
    (el gerente asignado y el Superadmin, que solo consulta); se muestran en todas las fases.
--}}
@can('proyecto.ver', $proyecto)
    @php
        $acta = App\Models\ActaConstitucion::query()->where('proyecto_id', $proyecto->id)->first();
        $interesados = App\Models\Interesado::query()->where('proyecto_id', $proyecto->id)->count();
    @endphp

    <x-ui.acceso-rapido titulo="Acta de constitución" icono="proyectos" :href="route('inicio.acta.show', $proyecto)">
        @if ($acta === null)
            Todavía no tiene acta: objetivo, alcance, presupuesto y aprobación del sponsor.
        @elseif ($acta->estado === App\Models\Enums\EstadoActa::Aprobada)
            Aprobada por el sponsor.
        @else
            En borrador, pendiente de la aprobación del sponsor.
        @endif
    </x-ui.acceso-rapido>

    <x-ui.acceso-rapido titulo="Interesados" icono="usuarios" :href="route('inicio.interesados.index', $proyecto)">
        @if ($interesados === 0)
            Sin interesados registrados todavía.
        @else
            {{ $interesados }} {{ $interesados === 1 ? 'interesado registrado' : 'interesados registrados' }}, con la matriz de poder e interés.
        @endif
    </x-ui.acceso-rapido>
@endcan

{{-- Roles RACI de un elemento de primer nivel (spec 006, historia 5; FR-018; contracts/rutas-http.md → raci). --}}
@extends('planificacion.partes.pagina', [
    'titulo' => 'Roles de '.$elemento->codigo.' '.$elemento->nombre,
    'descripcion' => 'Un solo Aprobador y al menos un Responsable completan la fila. Los cambios quedan en la bitácora.',
    'migas' => [['Matriz RACI', route('planificacion.raci.index', $proyecto)]],
])

@php
    $opciones = collect(App\Models\Enums\RolRaci::cases())->mapWithKeys(fn ($rol) => [$rol->value => $rol->value.' · '.$rol->etiqueta()])->all();
@endphp

@section('planificacion')
    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="route('planificacion.raci.update', [$proyecto, $elemento->id])" metodo="PUT" titulo="titulo-pagina">
            <x-formulario.error id="campo-roles" :mensaje="$errors->first('roles')" />
            @foreach ($miembros as $miembro)
                <x-formulario.seleccion :name="'roles['.$miembro->id.']'" :id="'campo-roles-'.$miembro->id" :label="$miembro->nombre.' ('.$miembro->rol.')'"
                    vacia="Sin rol" :opciones="$opciones" :value="old('roles.'.$miembro->id, ($roles[$miembro->id] ?? null)?->value)" />
            @endforeach
            <x-formulario.acciones>
                <x-formulario.boton>Guardar los roles</x-formulario.boton>
                <x-ui.enlace :href="route('planificacion.raci.index', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection

{{-- Configuración de los entregables de cada fase (spec 003, historia 5, FR-014; contracts/rutas-http.md). Solo el Superadmin. --}}
@extends('layouts.app')

@section('titulo', 'Entregables por fase')

@section('contenido')
    <x-ui.encabezado-pagina titulo="Entregables por fase"
        descripcion="Lo que cada proyecto debe completar en cada fase. Los obligatorios se exigen para pasar a la fase siguiente; los cambios cuentan al momento en todos los proyectos. Los entregables no se borran: se desactivan."
        :migas="[['Entregables por fase']]">
        <x-slot:acciones>
            <x-formulario.boton :href="route('entregables.create')">Nuevo entregable</x-formulario.boton>
        </x-slot:acciones>
    </x-ui.encabezado-pagina>

    @foreach ($porFase as $valorFase => $definiciones)
        @php($fase = App\Models\Enums\Fase::from($valorFase))
        <x-ui.tabla :id="'fase-'.$valorFase" :vacia="$definiciones->isEmpty()"
            :titulo="$fase->numero().'. '.$fase->etiqueta().': '.$definiciones->count().' '.($definiciones->count() === 1 ? 'entregable' : 'entregables')">
            <x-slot:cabecera>
                <th scope="col">Entregable</th>
                <th scope="col">Dominios de desempeño</th>
                <th scope="col">Tipo</th>
                <th scope="col">Estado</th>
                <th scope="col">Cómo se cumple</th>
                <th scope="col"><span class="sr-only">Acciones</span></th>
            </x-slot:cabecera>

            @foreach ($definiciones as $definicion)
                <tr>
                    <th scope="row">{{ $definicion->nombre }}</th>
                    <td>{{ collect($definicion->dominios)->map(fn ($dominio) => $dominio->etiqueta())->implode(', ') }}</td>
                    <td>
                        <x-ui.insignia :tipo="$definicion->obligatorio ? 'primario' : 'neutro'">{{ $definicion->obligatorio ? 'Obligatorio' : 'Opcional' }}</x-ui.insignia>
                    </td>
                    <td>
                        <x-ui.insignia :tipo="$definicion->activo ? 'exito' : 'neutro'">{{ $definicion->activo ? 'Activo' : 'Inactivo' }}</x-ui.insignia>
                    </td>
                    <td>{{ $definicion->esManual() ? 'Manual' : 'Automático (spec '.$definicion->spec.')' }}</td>
                    <td>
                        <x-ui.enlace :href="route('entregables.edit', $definicion)">Editar<span class="sr-only"> {{ $definicion->nombre }}</span></x-ui.enlace>
                    </td>
                </tr>
            @endforeach

            <x-slot:vacio>
                <x-ui.estado-vacio :titulo="'La fase '.$fase->etiqueta().' no tiene entregables.'">
                    <x-ui.enlace :href="route('entregables.create', ['fase' => $valorFase])">Crear un entregable en {{ $fase->etiqueta() }}</x-ui.enlace>
                </x-ui.estado-vacio>
            </x-slot:vacio>
        </x-ui.tabla>
    @endforeach
@endsection

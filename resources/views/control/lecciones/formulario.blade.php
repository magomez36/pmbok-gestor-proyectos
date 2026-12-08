{{-- Alta o edición de una lección aprendida (spec 008, FR-014). $leccion: la que se edita, o null en el alta. --}}
@extends('control.partes.pagina', [
    'titulo' => $leccion ? 'Editar la lección' : 'Registrar una lección',
    'descripcion' => $leccion ? $leccion->titulo : 'Se guardará con la fase actual del proyecto: '.$proyecto->fase->etiqueta().'.',
    'migas' => [['Lecciones aprendidas', route('control.lecciones.index', $proyecto)]],
])

@section('control')
    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="$leccion ? route('control.lecciones.update', [$proyecto, $leccion->id]) : route('control.lecciones.store', $proyecto)"
            :metodo="$leccion ? 'PUT' : 'POST'" titulo="titulo-pagina">
            <x-formulario.campo name="titulo" label="Título" maxlength="150" autocomplete="off" :value="$leccion?->titulo" requerido />
            <x-formulario.opciones name="es_positiva" legend="Qué tipo de lección es" :value="$leccion === null ? null : ($leccion->es_positiva ? '1' : '0')" requerido
                :opciones="['1' => ['Funcionó', 'Conviene repetirlo en otros proyectos.'], '0' => ['Mejorar', 'Causó un problema que se puede evitar.']]" />
            <x-formulario.area-texto name="descripcion" label="Qué pasó" maxlength="2000" :value="$leccion?->descripcion" ayuda="Hasta 2000 caracteres." requerido />
            <x-formulario.area-texto name="recomendacion" label="Recomendación" maxlength="2000" filas="3" :value="$leccion?->recomendacion" ayuda="Qué debería hacer el próximo proyecto. Hasta 2000 caracteres." requerido />
            <x-formulario.seleccion name="categoria" label="Categoría" vacia="Elige una categoría" :opciones="$categorias" :value="$leccion?->categoria" requerido />
            @include('control.partes.casillas', [
                'name' => 'dominios',
                'leyenda' => 'Dominios de desempeño',
                'ayuda' => 'Los dominios del PMBOK 7 con los que se relaciona.',
                'opciones' => collect(App\Models\Enums\DominioDesempeno::cases())->mapWithKeys(fn ($dominio) => [$dominio->value => $dominio->etiqueta()])->all(),
                'elegidas' => array_map(fn ($dominio) => $dominio->value, $leccion->dominios ?? []),
            ])
            <x-formulario.acciones>
                <x-formulario.boton>{{ $leccion ? 'Guardar los cambios' : 'Registrar la lección' }}</x-formulario.boton>
                <x-ui.enlace :href="route('control.lecciones.index', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection

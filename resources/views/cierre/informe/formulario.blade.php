{{-- Alta o edición del informe final (spec 009, historia 2; FR-007; contracts/rutas-http.md → Formularios). --}}
@extends('cierre.partes.pagina', [
    'titulo' => $informe ? 'Editar el informe final' : 'Redactar el informe final',
    'descripcion' => 'Las cifras de la comparación se calculan solas al guardar; aquí escribes el resumen, las conclusiones, un comentario por dimensión y qué criterios de calidad se cumplieron.',
    'migas' => [['Informe final', route('cierre.informe.show', $proyecto)]],
    'impedimento' => null,
])

@section('cierre')
    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="route('cierre.informe.update', $proyecto)" metodo="PUT" titulo="titulo-pagina">
            <x-formulario.area-texto name="resumen" label="Resumen" maxlength="2000" filas="5" :value="$informe?->resumen"
                ayuda="Qué se entregó y cómo terminó el proyecto; hasta 2000 caracteres." requerido />
            <x-formulario.area-texto name="comentario_alcance" label="Comentario del alcance" maxlength="1000" filas="2" :value="$comentarios['alcance']" ayuda="Opcional." />
            <x-formulario.area-texto name="comentario_cronograma" label="Comentario del cronograma" maxlength="1000" filas="2" :value="$comentarios['cronograma']" ayuda="Opcional." />
            <x-formulario.area-texto name="comentario_costo" label="Comentario del costo" maxlength="1000" filas="2" :value="$comentarios['costo']" ayuda="Opcional." />
            @if ($criterios === [])
                <p class="text-texto-secundario">El plan del proyecto no tiene criterios de calidad.</p>
            @else
                @include('cierre.partes.criterios', ['criterios' => $criterios, 'cumplidos' => $cumplidos])
            @endif
            <x-formulario.area-texto name="comentario_calidad" label="Comentario de la calidad" maxlength="1000" filas="2" :value="$comentarios['calidad']" ayuda="Opcional." />
            <x-formulario.area-texto name="conclusiones" label="Conclusiones" maxlength="2000" filas="4" :value="$informe?->conclusiones"
                ayuda="Qué recomienda el equipo para los proyectos siguientes; hasta 2000 caracteres." requerido />
            <x-formulario.acciones>
                <x-formulario.boton>Guardar el informe</x-formulario.boton>
                <x-ui.enlace :href="route('cierre.informe.show', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection

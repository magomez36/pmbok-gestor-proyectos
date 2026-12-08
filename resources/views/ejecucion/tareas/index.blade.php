{{--
    Tablero Kanban de tareas (spec 007, historia 1; FR-006; research D-12). Una sección por estado con su número de
    tareas; cada tarjeta dice en texto su actividad, responsable, avance y fechas, y se mueve con el control "Mover a"
    (sin arrastrar, WCAG 2.5.7). El orden del documento es el de las columnas.
--}}
@extends('ejecucion.partes.pagina', [
    'titulo' => 'Tablero de tareas',
    'descripcion' => 'El trabajo del proyecto por estado. El avance de cada actividad del cronograma es la media de sus tareas; al pasar una tarea a Hecha su avance es 100 %.',
    'actual' => 'tareas',
])

@php
    use App\Models\Enums\EstadoTarea;
    use App\Services\Planificacion\EntregablesPlanificacion as E;
    $total = collect($columnas)->sum(fn ($tareas) => $tareas->count());
@endphp

@section('acciones')
    @if ($editable && $total > 0)
        <x-formulario.boton :href="route('ejecucion.tareas.create', $proyecto)">Crear una tarea</x-formulario.boton>
    @endif
@endsection

@section('ejecucion')
    @if ($total === 0)
        <x-ui.estado-vacio titulo="Todavía no hay tareas.">
            Organiza el trabajo en tareas con su responsable. Puedes crear una tarea por cada actividad del cronograma de una vez y ajustarlas después.
            @if ($editable)
                <x-slot:acciones>
                    <form method="POST" action="{{ route('ejecucion.tareas.generar', $proyecto) }}">
                        @csrf
                        <x-formulario.boton>Crear las tareas del cronograma</x-formulario.boton>
                    </form>
                    <x-formulario.boton variante="secundario" :href="route('ejecucion.tareas.create', $proyecto)">Crear una tarea</x-formulario.boton>
                </x-slot:acciones>
            @endif
        </x-ui.estado-vacio>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            @foreach (EstadoTarea::cases() as $estado)
                @php($tareas = $columnas[$estado->value])
                <section aria-labelledby="columna-{{ $estado->value }}" class="flex flex-col gap-3 rounded-tarjeta bg-superficie-alterna p-3">
                    <h2 id="columna-{{ $estado->value }}" class="text-titulo-tarjeta font-semibold text-texto">
                        {{ $estado->etiqueta() }} <span class="text-pequeno font-normal text-texto-secundario">· {{ E::plural($tareas->count(), 'tarea', 'tareas') }}</span>
                    </h2>

                    @forelse ($tareas as $tarea)
                        <article id="tarea-{{ $tarea->id }}" aria-labelledby="tarea-{{ $tarea->id }}-titulo" tabindex="-1">
                            <x-ui.tarjeta>
                                <h3 id="tarea-{{ $tarea->id }}-titulo" class="font-semibold text-texto">
                                    @if ($editable)
                                        <x-ui.enlace :href="route('ejecucion.tareas.edit', [$proyecto, $tarea->id])">{{ $tarea->titulo }}</x-ui.enlace>
                                    @else
                                        {{ $tarea->titulo }}
                                    @endif
                                </h3>
                                <x-ui.datos class="text-pequeno">
                                    <dt>Actividad</dt>
                                    <dd>{{ $actividades[$tarea->actividad_id] ?? 'Sin actividad' }}</dd>
                                    <dt>Responsable</dt>
                                    <dd>{{ $miembros[$tarea->responsable_miembro_id] ?? 'Sin responsable' }}</dd>
                                    <dt>Avance</dt>
                                    <dd>{{ $tarea->porcentaje_avance }} %</dd>
                                    <dt>Planificada</dt>
                                    <dd>@include('ejecucion.partes.dia', ['dia' => $tarea->inicio_planificado]) a @include('ejecucion.partes.dia', ['dia' => $tarea->fin_planificado])</dd>
                                    @if ($tarea->inicio_real)
                                        <dt>Real</dt>
                                        <dd>@include('ejecucion.partes.dia', ['dia' => $tarea->inicio_real]) a @include('ejecucion.partes.dia', ['dia' => $tarea->fin_real, 'vacio' => 'en curso'])</dd>
                                    @endif
                                </x-ui.datos>

                                @if ($editable)
                                    <x-formulario.formulario :action="route('ejecucion.tareas.mover', [$proyecto, $tarea->id])" metodo="PATCH" :titulo="'tarea-'.$tarea->id.'-titulo'">
                                        <x-formulario.seleccion name="estado" :id="'mover-'.$tarea->id" label="Mover a"
                                            :opciones="collect(EstadoTarea::cases())->reject(fn ($otro) => $otro === $estado)->mapWithKeys(fn ($otro) => [$otro->value => $otro->etiqueta()])->all()" />
                                        <x-formulario.boton variante="secundario">Mover<span class="sr-only"> la tarea {{ $tarea->titulo }}</span></x-formulario.boton>
                                    </x-formulario.formulario>
                                @endif
                            </x-ui.tarjeta>
                        </article>
                    @empty
                        <p class="text-pequeno text-texto-secundario">Sin tareas en esta columna.</p>
                    @endforelse
                </section>
            @endforeach
        </div>
    @endif
@endsection

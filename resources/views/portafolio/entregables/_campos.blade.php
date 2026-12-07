{{-- Campos comunes del alta y la edición de un entregable de fase (data-model.md → definiciones_entregables). --}}
<x-formulario.campo name="nombre" label="Nombre" :value="$definicion?->nombre" maxlength="150" autocomplete="off"
    ayuda="Qué hay que entregar, en pocas palabras. Hasta 150 caracteres." requerido />
<x-formulario.area-texto name="descripcion" label="Descripción" :value="$definicion?->descripcion" maxlength="1000" filas="3"
    ayuda="Cuándo se da por cumplido; lo verán los gerentes. Hasta 1000 caracteres." requerido />
@include('portafolio.entregables._dominios', ['seleccionados' => array_map(fn ($d) => $d->value, $definicion?->dominios ?? [])])
<x-formulario.opciones name="obligatorio" legend="¿Es obligatorio para avanzar?" requerido
    :value="$definicion === null ? '1' : ($definicion->obligatorio ? '1' : '0')"
    :opciones="['1' => ['Obligatorio', 'El proyecto no puede pasar a la fase siguiente sin completarlo.'], '0' => ['Opcional', 'Se muestra en la fase, pero no impide avanzar.']]" />

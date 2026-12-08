{{--
    Campos del interesado (spec 004, FR-008; contracts/rutas-http.md → "Campos del formulario del interesado").
    Junto a poder e interés, la ayuda fija de los cuadrantes (research D-14, sin JavaScript).
    $interesado: el que se edita, o null en el alta.
--}}
@use('App\Services\Inicio\CuadranteInteresado')

@php
    $niveles = [1 => 'Muy bajo', 2 => 'Bajo', 3 => 'Medio', 4 => 'Alto', 5 => 'Muy alto'];
    $opcionesNivel = collect($niveles)->mapWithKeys(fn ($texto, $valor) => [$valor => [$texto, "Nivel {$valor} de 5."]])->all();
    $siNo = fn (?bool $valor) => $valor === null ? null : ($valor ? '1' : '0');
@endphp

<x-formulario.campo name="nombre" label="Nombre" maxlength="150" autocomplete="off" :value="$interesado?->nombre" requerido />
<x-formulario.campo name="cargo" label="Rol o cargo" maxlength="150" autocomplete="off" :value="$interesado?->cargo" requerido />
<x-formulario.campo name="organizacion" label="Organización" maxlength="150" autocomplete="off" :value="$interesado?->organizacion"
    ayuda="Por ejemplo, el área de la universidad o la empresa externa." requerido />
<x-formulario.campo name="correo" type="email" label="Correo" maxlength="254" autocomplete="off" :value="$interesado?->correo" />
<x-formulario.opciones name="es_interno" legend="Interno o externo" :value="$siNo($interesado?->es_interno)" requerido
    :opciones="['1' => ['Interno', 'Pertenece a la organización que hace el proyecto.'], '0' => ['Externo', 'Cliente, proveedor, regulador u otra organización.']]" />

<x-formulario.opciones name="poder" legend="Poder" :value="$interesado?->poder" :opciones="$opcionesNivel" requerido />
<x-formulario.opciones name="interes" legend="Interés" :value="$interesado?->interes" :opciones="$opcionesNivel" requerido />

<x-ui.tarjeta titulo="Cómo se clasifica en la matriz" nivel="2" id="ayuda-cuadrantes">
    <p>Se considera alto un poder o un interés de 3 o más.</p>
    <ul class="flex flex-col gap-2">
        @foreach (CuadranteInteresado::ordenMatriz() as $cuadrante)
            <li><span class="font-semibold">{{ $cuadrante->etiqueta() }}:</span> {{ mb_strtolower($cuadrante->regla()) }}. {{ $cuadrante->estrategiaRecomendada() }}</li>
        @endforeach
    </ul>
</x-ui.tarjeta>

<x-formulario.area-texto name="estrategia" label="Estrategia de involucramiento" maxlength="1000" filas="4" :value="$interesado?->estrategia"
    ayuda="Cómo y con qué frecuencia lo vas a involucrar; hasta 1000 caracteres." requerido />
<x-formulario.opciones name="es_patrocinador" legend="¿Es el sponsor del proyecto?" :value="$siNo($interesado?->es_patrocinador)" requerido
    :opciones="['1' => ['Sí', 'Es quien aprueba el acta de constitución.'], '0' => ['No', 'Otro interesado del proyecto.']]" />

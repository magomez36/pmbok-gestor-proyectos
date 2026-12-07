{{--
    Campos del acta de constitución (spec 004, FR-001; contracts/rutas-http.md → "Campos del formulario del acta").
    $acta: el acta que se edita, o null en el alta. Los supuestos y restricciones van uno por línea (research D-12)
    y el presupuesto se escribe con coma decimal (D-10).
--}}
@use('App\Services\Inicio\ImporteEnTexto')
@use('App\Services\Inicio\ListaDeLineas')

<x-formulario.area-texto name="objetivo" label="Objetivo" maxlength="2000" filas="3" :value="$acta?->objetivo"
    ayuda="Qué quiere conseguir el proyecto, en una o dos frases; hasta 2000 caracteres." requerido />
<x-formulario.area-texto name="justificacion" label="Justificación de negocio" maxlength="2000" filas="4" :value="$acta?->justificacion"
    ayuda="Por qué la organización necesita el proyecto y qué pasa si no se hace; hasta 2000 caracteres." requerido />
<x-formulario.area-texto name="alcance_alto_nivel" label="Alcance de alto nivel" maxlength="4000" filas="5" :value="$acta?->alcance_alto_nivel"
    ayuda="Qué incluye y qué no incluye el proyecto, sin detallar todavía el trabajo; hasta 4000 caracteres." requerido />
<x-formulario.campo name="presupuesto" label="Presupuesto preliminar (USD)" inputmode="decimal" autocomplete="off" maxlength="20"
    :value="$acta ? ImporteEnTexto::desdeCentavos($acta->presupuesto_preliminar_centavos) : null"
    ayuda="Usa coma para los decimales: 45000,50. Los puntos de miles son opcionales." requerido />
<x-formulario.fecha name="fecha_inicio_preliminar" label="Fecha preliminar de inicio" :value="$acta?->fecha_inicio_preliminar" requerido />
<x-formulario.fecha name="fecha_fin_preliminar" label="Fecha preliminar de fin" :value="$acta?->fecha_fin_preliminar"
    ayuda="Posterior a la fecha de inicio." requerido />

<fieldset class="flex flex-col gap-campo">
    <legend class="font-semibold text-texto">Sponsor del proyecto</legend>
    <p id="ayuda-sponsor" class="text-texto-secundario">Es quien aprueba el acta. No necesita una cuenta en el sistema.</p>
    <x-formulario.campo name="patrocinador_nombre" label="Nombre del sponsor" maxlength="150" autocomplete="off" :value="$acta?->patrocinador['nombre'] ?? null" requerido />
    <x-formulario.campo name="patrocinador_cargo" label="Cargo del sponsor" maxlength="150" autocomplete="off" :value="$acta?->patrocinador['cargo'] ?? null"
        ayuda="Se registra como el rol de quien aprueba el acta." requerido />
    <x-formulario.campo name="patrocinador_correo" type="email" label="Correo del sponsor" maxlength="254" autocomplete="off" :value="$acta?->patrocinador['correo'] ?? null" />
</fieldset>

<x-formulario.area-texto name="supuestos" label="Supuestos" filas="4" :value="$acta ? ListaDeLineas::aTexto($acta->supuestos) : null"
    ayuda="Uno por línea, entre 1 y 20, de hasta 500 caracteres cada uno." requerido />
<x-formulario.area-texto name="restricciones" label="Restricciones" filas="4" :value="$acta ? ListaDeLineas::aTexto($acta->restricciones) : null"
    ayuda="Una por línea, entre 1 y 20, de hasta 500 caracteres cada una." requerido />

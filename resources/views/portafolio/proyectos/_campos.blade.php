{{-- Campos comunes de alta y edición de un proyecto (spec 003, FR-001, FR-003). --}}
<x-formulario.campo name="nombre" label="Nombre del proyecto" :value="$proyecto?->nombre" autocomplete="off" maxlength="150" requerido />
<x-formulario.area-texto name="descripcion" label="Descripción" :value="$proyecto?->descripcion" maxlength="2000" filas="4"
    ayuda="Opcional. Qué se va a construir y para quién; hasta 2000 caracteres." />
<x-formulario.seleccion name="gerente_id" label="Gerente del proyecto" vacia="Elige un gerente" :opciones="$gerentes" :value="$proyecto?->gerente_id"
    ayuda="Solo aparecen los gerentes de proyecto con la cuenta activa." requerido />

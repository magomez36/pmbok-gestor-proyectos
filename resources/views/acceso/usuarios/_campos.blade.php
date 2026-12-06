{{-- Campos comunes de alta y edición de usuario (spec 002, FR-014). Son datos de otra persona: sin autocompletar. --}}
<x-formulario.campo name="name" label="Nombre completo" :value="$usuario?->name" autocomplete="off" maxlength="120" requerido />
<x-formulario.campo name="email" type="email" label="Correo electrónico" :value="$usuario?->email" autocomplete="off" maxlength="254"
    ayuda="Le enviaremos aquí el enlace para establecer su contraseña." requerido />
<x-formulario.opciones name="rol" legend="Rol" :value="$usuario?->rol" requerido
    :opciones="collect($roles)->mapWithKeys(fn ($rol) => [$rol->value => [$rol->etiqueta(), $rol->descripcion()]])->all()" />

{{-- Vista solo para tests (spec 002): ejercita los componentes de formulario accesibles. --}}
<x-formulario.resumen-errores />
<form method="POST" action="/">
    <x-formulario.campo name="email" type="email" label="Correo electrónico" autocomplete="username" ayuda="El correo con el que te registró la PMO." requerido />
    <x-formulario.campo name="password" type="password" label="Contraseña" autocomplete="current-password" requerido />
    <x-formulario.opciones name="rol" legend="Rol" :opciones="['superadmin' => ['Superadmin', 'Gestiona usuarios.'], 'administrador' => ['Gerente de proyecto', 'Gestiona sus proyectos.']]" requerido />
    <x-formulario.boton>Iniciar sesión</x-formulario.boton>
</form>

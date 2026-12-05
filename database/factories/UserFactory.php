<?php

namespace Database\Factories;

use App\Models\Rol;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * La contraseña de los usuarios de la factory (se calcula una sola vez).
     */
    protected static ?string $password;

    /**
     * Por defecto: gerente de proyecto activo con la contraseña "password".
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'rol' => Rol::Administrador,
            'activo' => true,
        ];
    }

    public function superadmin(): static
    {
        return $this->state(fn () => ['rol' => Rol::Superadmin]);
    }

    public function gerente(): static
    {
        return $this->state(fn () => ['rol' => Rol::Administrador]);
    }

    public function desactivado(): static
    {
        return $this->state(fn () => ['activo' => false, 'desactivado_en' => now()]);
    }

    /** Usuario recién creado que todavía no ha usado el enlace para establecer su contraseña. */
    public function sinContrasena(): static
    {
        return $this->state(fn () => ['password' => null, 'remember_token' => null]);
    }
}

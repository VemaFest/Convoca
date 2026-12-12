<?php

namespace Database\Factories;

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\User;
use App\Support\EquipoDePermisos;
use App\Support\Inquilino;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            // Por omisión, un usuario de organización: el privilegio mínimo. El
            // Superadministrador se pide explícito con ->superadministrador().
            'id_organizacion' => fn () => self::crearOrganizacion()->id_organizacion,
        ];
    }

    /** Superadministrador (RN-11): sin organización. */
    public function superadministrador(): static
    {
        return $this->state(['id_organizacion' => null]);
    }

    /** Usuario de una organización que ya existe. */
    /**
     * Asigna el rol dentro de la organización del usuario (o en la plataforma, si es Superadministrador).
     * Requiere que los roles existan: `$this->seed(RolesSeeder::class)`.
     */
    public function conRol(Rol $rol): static
    {
        return $this->afterCreating(function (User $usuario) use ($rol) {
            Inquilino::como($usuario->id_organizacion ?? EquipoDePermisos::PLATAFORMA, fn () => $usuario->assignRole($rol->value));
        });
    }

    public function deOrganizacion(Organizacion $organizacion): static
    {
        return $this->state(['id_organizacion' => $organizacion->id_organizacion]);
    }

    /**
     * Crea una organización para el usuario. La auditoría exige un actor y el
     * usuario que se está creando todavía no existe, así que se usa un
     * Superadministrador auxiliar y se devuelve la sesión al estado anterior.
     */
    private static function crearOrganizacion(): Organizacion
    {
        $anterior = Auth::user();
        $auxiliar = User::factory()->superadministrador()->create();

        Auth::setUser($auxiliar);

        try {
            return Organizacion::factory()->create();
        } finally {
            if ($anterior === null) {
                Auth::forgetGuards();
            } else {
                Auth::setUser($anterior);
            }
        }
    }
}

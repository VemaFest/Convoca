<?php

namespace Database\Factories;

use App\Models\Organizacion;
use App\Models\User;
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

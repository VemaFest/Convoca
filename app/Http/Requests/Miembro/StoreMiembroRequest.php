<?php

namespace App\Http\Requests\Miembro;

use App\Models\ComiteEvento;
use App\Models\ComiteMiembro;
use App\Models\Participante;
use App\Models\RolComite;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * No lleva `id_comite`: sale de la URL.
 */
class StoreMiembroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', ComiteMiembro::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            // RF-M5-02: el Global Scope deja fuera a los de otra organización y a los de la papelera.
            'id_participante' => ['bail', 'required', 'integer', function (string $atributo, mixed $valor, Closure $fallar): void {
                if (! Participante::query()->whereKey($valor)->exists()) {
                    $fallar('Elegí un participante de tu organización.');

                    return;
                }

                /** @var ComiteEvento $comite */
                $comite = $this->route('comite');
                $existente = $comite->miembros()->withTrashed()->where('id_participante', $valor)->first();

                if ($existente !== null) {
                    $fallar($existente->trashed()
                        ? 'Esa persona está en la papelera de este comité; restaurala en vez de agregarla de nuevo.'
                        : 'Esa persona ya está en este comité.');
                }
            }],
            'id_rol_comite' => self::reglasDeRol(),
        ];
    }

    /**
     * @return array<int, mixed>
     */
    public static function reglasDeRol(): array
    {
        return ['bail', 'required', 'integer', function (string $atributo, mixed $valor, Closure $fallar): void {
            if (! RolComite::query()->whereKey($valor)->exists()) {
                $fallar('Elegí un rol de comité.');
            }
        }];
    }
}

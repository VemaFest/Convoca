<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representación pública de un usuario: sin contraseña, sin `remember_token` y sin
 * nada que no esté previsto. `roles` son los de su organización.
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'id_organizacion' => $this->id_organizacion,
            'name' => $this->name,
            'username' => $this->username,
            'id_participante' => $this->id_participante,
            'roles' => $this->roles->pluck('name')->values()->all(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

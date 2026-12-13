<?php

namespace App\Http\Requests\Evento;

use App\Models\EstadoEvento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Lo usan la pantalla de confirmación (GET) y el cambio (PATCH). Acá solo se comprueba que `estado` sea un destino
 * posible; si desde el estado actual se puede llegar lo decide `EventoEstadoService`.
 */
class CambiarEstadoEventoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('cambiarEstado', $this->route('evento'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'estado' => ['required', 'integer', Rule::in([EstadoEvento::ABIERTO, EstadoEvento::CERRADO, EstadoEvento::FINALIZADO, EstadoEvento::CANCELADO])],
        ];
    }

    public function estado(): int
    {
        return (int) $this->validated('estado');
    }
}

<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Inscripcion;
use App\Support\Auditoria;
use App\Support\Bloqueo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Cambiar el token de una inscripción cuando el gafete se pierde o el enlace se filtra (RF-M7-07). El anterior deja
 * de abrir la puerta y la consulta en el mismo momento.
 */
class RegenerarQrService
{
    /** @throws ReglaDeNegocio */
    public function exigirRegenerable(Inscripcion $inscripcion): void
    {
        if ($inscripcion->id_estado_inscripcion === EstadoInscripcion::CANCELADA || $inscripcion->evento->id_estado_evento === EstadoEvento::CANCELADO) {
            throw new ReglaDeNegocio('No se regenera el código de una inscripción cancelada ni de un evento cancelado.');
        }
    }

    public function regenerar(Inscripcion $inscripcion): void
    {
        // Se lee antes de la transacción: dentro, la primera consulta tiene que ser el bloqueo (CLAUDE.md §3.1.1).
        $evento = $inscripcion->evento;

        DB::transaction(function () use ($inscripcion, $evento): void {
            // El mismo orden que el registro de entrada: evento e inscripción.
            Bloqueo::tomar($evento);
            Bloqueo::tomar($inscripcion);
            $inscripcion->setRelation('evento', $evento);
            $this->exigirRegenerable($inscripcion);

            $inscripcion->regenerarCodigo();
            $inscripcion->save();

            // Sin el token en el registro: es la credencial (RN-45).
            Auditoria::registrar('inscripcion.qr_regenerado', Auth::user(), $evento->organizacion, [
                'inscripcion' => $inscripcion->getKey(),
            ]);
        });
    }
}

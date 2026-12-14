<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
use App\Jobs\EnviarGafete;
use App\Mail\GafeteConQr;
use App\Models\EstadoInscripcion;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * El gafete con QR por correo (RF-M7-09): sale solo al confirmar la inscripción y se puede reenviar. Es la entrada
 * de la persona: con él se escanea en recepción y se le entrega el gafete impreso.
 */
class EnviarGafeteService
{
    public function __construct(private GafetePdfService $gafetes) {}

    public function puedeEnviar(Inscripcion $inscripcion): bool
    {
        return $inscripcion->id_estado_inscripcion === EstadoInscripcion::CONFIRMADA
            && filled($inscripcion->participante->correo_electronico)
            && $this->gafetes->incluidosEnElPlan()
            && $this->gafetes->disponible($inscripcion);
    }

    /**
     * El envío que sale solo: va después de responder y sin cola, y una falla no deshace la confirmación (RNF-23).
     */
    public function alConfirmar(Inscripcion $inscripcion): void
    {
        if ($this->puedeEnviar($inscripcion)) {
            EnviarGafete::dispatchAfterResponse($inscripcion->evento->id_organizacion, $inscripcion->getKey());
        }
    }

    /**
     * @throws ReglaDeNegocio si no corresponde enviarlo o el servidor de correo no lo aceptó
     */
    public function enviar(Inscripcion $inscripcion): void
    {
        if (! $this->puedeEnviar($inscripcion)) {
            throw new ReglaDeNegocio('El gafete se envía solo a una inscripción Confirmada de una persona con correo.');
        }

        try {
            Mail::to($inscripcion->participante->correo_electronico)->send(new GafeteConQr(
                $inscripcion,
                Organizacion::findOrFail($inscripcion->evento->id_organizacion),
                $this->gafetes->individual($inscripcion, 'credencial')->output(),
            ));
        } catch (TransportExceptionInterface $error) {
            report($error);

            throw new ReglaDeNegocio('No se pudo enviar el correo. Probá de nuevo en unos minutos.');
        }
    }
}

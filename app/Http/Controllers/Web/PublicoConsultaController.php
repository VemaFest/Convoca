<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Inscripcion;
use App\Queries\ConsultaInscripcionQuery;
use App\Services\GafetePdfService;
use App\Services\QrService;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * La confirmación y consulta de una inscripción (RF-M6-07 y 10). **No muestra ningún dato de la persona:** el
 * formulario reutiliza participantes por identidad o correo, así que quien conozca los de otro puede llegar a tener
 * un enlace como este.
 */
class PublicoConsultaController extends Controller
{
    // La dirección es la credencial: que no quede en cachés, ni viaje como Referer, ni se indexe.
    private const RESERVADA = [
        'Cache-Control' => 'no-store, private',
        'Referrer-Policy' => 'no-referrer',
        'X-Robots-Tag' => 'noindex, nofollow',
    ];

    public function show(string $slug, string $codigo, ConsultaInscripcionQuery $consulta, QrService $qr, GafetePdfService $gafetes): Response
    {
        $inscripcion = $consulta->porCodigo($codigo);
        $cancelado = $inscripcion->evento->id_estado_evento === EstadoEvento::CANCELADO;

        return response()->view('portal.consulta', [
            'inscripcion' => $inscripcion,
            'eventoCancelado' => $cancelado,
            // Solo quien puede entrar ve su código: Confirmada y con el evento en pie.
            // El gafete, impreso o en pantalla, depende del plan (RN-20).
            'qr' => $this->puedeEntrar($inscripcion) && $gafetes->incluidosEnElPlan() ? $qr->png($inscripcion->codigo_qr) : null,
            'enEspera' => $inscripcion->id_estado_inscripcion === EstadoInscripcion::LISTA_ESPERA,
            // RN-46: cuándo se puede cobrar. El saldo ya viene calculado por la base.
            'porPagar' => ! $cancelado && (float) $inscripcion->saldo > 0
                && in_array($inscripcion->id_estado_inscripcion, [EstadoInscripcion::PENDIENTE, EstadoInscripcion::CONFIRMADA], true),
        ])->withHeaders(self::RESERVADA);
    }

    /** RF-M7-06: la persona descarga su gafete desde su enlace, estando confirmada (RF-M6-10). */
    public function gafete(string $slug, string $codigo, ConsultaInscripcionQuery $consulta, GafetePdfService $gafetes): HttpResponse
    {
        $inscripcion = $consulta->porCodigo($codigo);
        abort_unless($this->puedeEntrar($inscripcion), 404);

        $respuesta = $gafetes->individual($inscripcion, 'credencial')->download('mi-gafete.pdf');
        $respuesta->headers->add(self::RESERVADA);

        return $respuesta;
    }

    private function puedeEntrar(Inscripcion $inscripcion): bool
    {
        return $inscripcion->id_estado_inscripcion === EstadoInscripcion::CONFIRMADA
            && $inscripcion->evento->id_estado_evento !== EstadoEvento::CANCELADO;
    }
}

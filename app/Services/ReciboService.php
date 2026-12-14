<?php

namespace App\Services;

use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Pago;
use App\Support\ImagenIncrustada;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as Documento;

/**
 * El recibo de un pago (RF-M3-20), compartido por la web y la API.
 */
class ReciboService
{
    public function pdf(Pago $pago): Documento
    {
        return Pdf::loadView('pagos.recibo', $this->datos($pago))->setPaper('letter');
    }

    /**
     * @return array{pago: Pago, inscripcion: Inscripcion, organizacion: Organizacion, logo: ?string, saldo: string}
     */
    public function datos(Pago $pago): array
    {
        $inscripcion = $pago->inscripcion->load(['evento', 'participante']);
        $organizacion = Organizacion::findOrFail($inscripcion->evento->id_organizacion);

        return [
            'pago' => $pago->load('metodo'),
            'inscripcion' => $inscripcion,
            'organizacion' => $organizacion,
            'logo' => ImagenIncrustada::dePublico($organizacion->logo_path),
            'saldo' => $this->saldoDespuesDe($pago),
        ];
    }

    /**
     * El saldo que quedó al registrar este pago: el monto menos lo abonado hasta él, sin los anulados (RN-44). La
     * vista solo da el saldo de hoy, y el recibo de un abono viejo no puede decir otra cosa que lo que pasó con él.
     * La cuenta va en la base, con DECIMAL.
     */
    private function saldoDespuesDe(Pago $pago): string
    {
        return Inscripcion::query()->whereKey($pago->id_inscripcion)
            ->selectRaw('inscripciones.monto - (select coalesce(sum(p.monto), 0) from pagos as p where p.id_inscripcion = inscripciones.id_inscripcion and p.deleted_at is null and p.id_pago <= ?) as saldo', [$pago->getKey()])
            ->firstOrFail()
            ->getAttribute('saldo');
    }
}

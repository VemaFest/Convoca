<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Support\ImagenIncrustada;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as Documento;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/** El gafete en PDF (RF-M7-01), compartido por el panel, el enlace público y la API. */
class GafetePdfService
{
    /** Ancho y alto en puntos (RF-M7-08): credencial de 10 × 14 cm y media carta. */
    public const FORMATOS = [
        'credencial' => [283.46, 396.85],
        'media_carta' => [396.0, 612.0],
    ];

    /** Quién puede llevar gafete: los que ocupan o piden un lugar en un evento que no se canceló. */
    public const ESTADOS = [EstadoInscripcion::PENDIENTE, EstadoInscripcion::CONFIRMADA];

    public function __construct(private QrService $qr) {}

    public function disponible(Inscripcion $inscripcion): bool
    {
        return in_array($inscripcion->id_estado_inscripcion, self::ESTADOS, true)
            && $inscripcion->evento->id_estado_evento !== EstadoEvento::CANCELADO;
    }

    public function exigirDisponible(Inscripcion $inscripcion): void
    {
        if (! $this->disponible($inscripcion)) {
            throw new ReglaDeNegocio('No hay gafete para una inscripción cancelada o en lista de espera, ni para un evento cancelado.');
        }
    }

    /** Uno solo, en una hoja del tamaño del gafete. */
    public function individual(Inscripcion $inscripcion, string $formato): Documento
    {
        [$ancho, $alto] = self::FORMATOS[$formato];

        return Pdf::loadView('gafetes.pdf', ['hojas' => $this->datos(collect([$inscripcion]))->chunk(1), 'formato' => $formato])
            ->setPaper([0, 0, $ancho, $alto])
            ->setOption('isFontSubsettingEnabled', true);
    }

    /**
     * Lo que se imprime de cada uno. Del token solo sale su QR: nunca como texto (RN-45).
     *
     * @param  Collection<int, Inscripcion>  $inscripciones
     * @return Collection<int, array{nombre: string, evento: string, fecha: string, organizacion: string, logoOrganizacion: ?string, logoEvento: ?string, qr: string}>
     */
    public function datos(Collection $inscripciones): Collection
    {
        EloquentCollection::make($inscripciones)->loadMissing(['evento', 'participante']);
        // Los logos se leen una vez por evento, no una vez por gafete.
        $porEvento = $inscripciones->pluck('evento')->unique('id_evento')->mapWithKeys(function ($evento): array {
            $organizacion = Organizacion::findOrFail($evento->id_organizacion);

            return [$evento->id_evento => [
                'evento' => $evento->nombre_evento,
                'fecha' => $evento->fecha_inicio->format('d/m/Y'),
                'organizacion' => $organizacion->nombre_organizacion,
                'logoOrganizacion' => ImagenIncrustada::dePublico($organizacion->logo_path),
                'logoEvento' => ImagenIncrustada::dePublico($evento->logo_path),
            ]];
        });

        return $inscripciones->values()->toBase()->map(fn (Inscripcion $inscripcion): array => $porEvento[$inscripcion->id_evento] + [
            'nombre' => $inscripcion->participante->nombreCompleto(),
            'qr' => $this->qr->png($inscripcion->codigo_qr),
        ]);
    }
}

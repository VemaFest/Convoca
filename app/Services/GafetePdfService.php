<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
use App\Models\ComiteMiembro;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Queries\GafeteQuery;
use App\Support\ImagenIncrustada;
use App\Support\Inquilino;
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

    /**
     * Gafetes por archivo. `dompdf` tarda unos 16 s y usa menos de 100 MB con 100; con 300 pasaba de 45 s y el
     * servidor web lo cortaba. Un lote mayor se baja en partes, sin cola ni proceso aparte (RNF-05).
     */
    public const POR_ARCHIVO = 100;

    /** Los de recepción no llevan QR y entran 9 por hoja: 20 hojas por archivo. */
    public const POR_ARCHIVO_RECEPCION = 180;

    public function __construct(private QrService $qr, private GafeteQuery $consulta) {}

    /** El plan de la organización en la que se actúa (RN-20). */
    public function incluidosEnElPlan(): bool
    {
        return (bool) Organizacion::find(Inquilino::id())?->plan->incluye_gafetes;
    }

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

    public function exigirEvento(Evento $evento): void
    {
        if ($evento->id_estado_evento === EstadoEvento::CANCELADO) {
            throw new ReglaDeNegocio('El evento está cancelado: no se imprimen gafetes.');
        }
    }

    /** Dos por hoja carta horizontal. */
    public function lote(Evento $evento, string $filtro, string $formato, int $parte): Documento
    {
        $this->exigirEvento($evento);

        $inscripciones = $this->consulta->delEvento($evento, $filtro)
            ->forPage($parte, self::POR_ARCHIVO)->get();

        if ($inscripciones->isEmpty()) {
            throw new ReglaDeNegocio('No hay ninguna inscripción con ese filtro.');
        }

        $this->darTiempo();

        return Pdf::loadView('gafetes.pdf', ['hojas' => $this->datos($inscripciones)->chunk(2), 'formato' => $formato, 'lote' => true])
            ->setPaper('letter', 'landscape')
            ->setOption('isFontSubsettingEnabled', true);
    }

    /** El lote para entregar en recepción: sin QR, nueve por hoja carta vertical (RF-M7-10). */
    public function recepcion(Evento $evento, string $filtro, int $parte): Documento
    {
        $this->exigirEvento($evento);

        $personas = $this->consulta->personas($evento, $filtro)->forPage($parte, self::POR_ARCHIVO_RECEPCION)->get();

        if ($personas->isEmpty()) {
            throw new ReglaDeNegocio('No hay nadie a quien imprimirle gafete con ese filtro.');
        }

        $this->darTiempo();

        return $this->hojasDeRecepcion($evento, $personas);
    }

    /** El de una sola persona, del mismo tamaño, para quien llega sin que se lo hayan impreso. */
    public function recepcionDe(Inscripcion $inscripcion): Documento
    {
        return $this->hojasDeRecepcion($inscripcion->evento, collect([$inscripcion->participante]));
    }

    /**
     * @param  Collection<int, Participante>  $personas
     * @return Collection<int, array{nombre: string, evento: string, organizacion: string, logoOrganizacion: ?string, logoEvento: ?string, comites: array<int, string>}>
     */
    public function datosRecepcion(Evento $evento, Collection $personas): Collection
    {
        $organizacion = Organizacion::findOrFail($evento->id_organizacion);
        $comites = $this->consulta->miembros($evento)->with(['comite', 'rol'])->get()
            ->sortBy('comite.nombre_comite')
            ->groupBy('id_participante');
        $comun = [
            'evento' => $evento->nombre_evento,
            'organizacion' => $organizacion->nombre_organizacion,
            'logoOrganizacion' => ImagenIncrustada::dePublico($organizacion->logo_path),
            'logoEvento' => ImagenIncrustada::dePublico($evento->logo_path),
        ];

        return $personas->values()->toBase()->map(fn (Participante $persona): array => $comun + [
            'nombre' => $persona->nombreCompleto(),
            'comites' => $comites->get($persona->getKey(), collect())
                ->map(fn (ComiteMiembro $miembro): string => $miembro->comite->nombre_comite.' · '.$miembro->rol->nombre_rol_comite)
                ->values()->all(),
        ]);
    }

    /** Un lote grande pasa de los 30 s del servidor web. Donde no hay límite (la consola) no se pone uno. */
    private function darTiempo(): void
    {
        if ((int) ini_get('max_execution_time') > 0) {
            set_time_limit(90);
        }
    }

    /**
     * @param  Collection<int, Participante>  $personas
     */
    private function hojasDeRecepcion(Evento $evento, Collection $personas): Documento
    {
        return Pdf::loadView('gafetes.recepcion', ['hojas' => $this->datosRecepcion($evento, $personas)->chunk(9)])
            ->setPaper('letter', 'portrait')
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

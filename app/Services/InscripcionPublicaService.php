<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Support\ActorDelPortal;
use App\Support\Bloqueo;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * La inscripción desde el portal público (RF-M6-04 a 06): resuelve o crea al participante y lo inscribe, todo en
 * una transacción. La comparten la web y la API.
 *
 * Quien envía es un desconocido: **ningún mensaje de otro servicio puede salir de acá**, porque los del panel
 * nombran a la persona, el plan o la papelera. Los rechazos se escriben acá y no cuentan nada de lo guardado.
 */
class InscripcionPublicaService
{
    public function __construct(
        private readonly ParticipanteBuscadorService $buscador,
        private readonly ParticipanteService $participantes,
        private readonly InscripcionService $inscripciones,
    ) {}

    /**
     * @param  array<string, mixed>  $datos  los validados por InscripcionPublicaRequest
     *
     * @throws ReglaDeNegocio con un mensaje que se puede mostrar a cualquiera
     */
    public function inscribir(Organizacion $organizacion, Evento $evento, array $datos): Inscripcion
    {
        return ActorDelPortal::actuar(fn () => DB::transaction(function () use ($organizacion, $evento, $datos): Inscripcion {
            // Antes de leer nada: serializa los envíos de la organización y fija el estado del evento.
            Bloqueo::tomar($organizacion);
            Bloqueo::tomar($evento);

            if (! $organizacion->permiteAcceso() || $evento->trashed() || ! $evento->admiteInscripciones()) {
                throw new ReglaDeNegocio('Las inscripciones de este evento están cerradas.');
            }

            $participante = $this->resolver($organizacion, $datos);

            if ($evento->inscripciones()->withTrashed()->where('id_participante', $participante->getKey())->exists()) {
                throw new ReglaDeNegocio("Ya hay una inscripción con esos datos para este evento. Si tenés dudas, escribí a {$organizacion->correo_contacto}.");
            }

            try {
                return $this->inscripciones->inscribir($evento, $participante, []);
            } catch (ReglaDeNegocio) {
                throw $this->noSePudo($organizacion);
            }
        }));
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function resolver(Organizacion $organizacion, array $datos): Participante
    {
        $identidad = $datos['identidad'] ?? null;

        $participante = $this->buscador->porIdentidad($identidad);
        $delCorreo = $this->buscador->porCorreo($datos['correo_electronico'] ?? null);

        if ($participante === null && $delCorreo !== null) {
            // El correo es de alguien con OTRA identidad (un hijo que usa el correo de su madre): no se le inscribe
            // en lugar de esa persona, ni se crea un segundo registro con su correo.
            if (filled($identidad) && filled($delCorreo->identidad)) {
                throw $this->noSePudo($organizacion);
            }

            $participante = $delCorreo;
        }

        if ($participante?->trashed()) {
            throw $this->noSePudo($organizacion);
        }

        $campos = array_intersect_key($datos, array_flip(['nombres', 'apellidos', 'identidad', 'correo_electronico', 'telefono', 'fecha_nacimiento', 'id_sexo']));

        if ($participante === null) {
            try {
                $participante = $this->participantes->crear($campos);
            } catch (ValidationException) {
                throw $this->noSePudo($organizacion); // el límite del plan es un asunto de la organización.
            }
        } else {
            $this->completar($participante, $campos, $delCorreo);
        }

        // El contacto es un dato faltante como los demás: el que ya está no se toca.
        if (filled($datos['nombre_contacto'] ?? null) && ! $participante->contactos()->exists()) {
            $participante->contactos()->create([
                'nombre_contacto' => $datos['nombre_contacto'],
                'parentesco' => $datos['parentesco'] ?? null,
                'telefono' => $datos['telefono_contacto'],
            ]);
        }

        return $participante;
    }

    /**
     * Solo llena lo que está vacío: un desconocido no puede cambiar lo que la organización ya tiene.
     *
     * @param  array<string, mixed>  $campos
     */
    private function completar(Participante $participante, array $campos, ?Participante $delCorreo): void
    {
        $faltan = array_filter(
            array_intersect_key($campos, array_flip(['identidad', 'correo_electronico', 'telefono', 'fecha_nacimiento'])),
            fn (mixed $valor, string $campo) => filled($valor) && blank($participante->getAttribute($campo)),
            ARRAY_FILTER_USE_BOTH,
        );

        if ($delCorreo !== null && ! $delCorreo->is($participante)) {
            unset($faltan['correo_electronico']); // ese correo ya es de otra persona.
        }

        if ($faltan !== []) {
            $this->participantes->actualizar($participante, $faltan);
        }
    }

    private function noSePudo(Organizacion $organizacion): ReglaDeNegocio
    {
        return new ReglaDeNegocio("No pudimos completar tu inscripción en línea. Escribí a {$organizacion->correo_contacto} para que te anoten.");
    }
}

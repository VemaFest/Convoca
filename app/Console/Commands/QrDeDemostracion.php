<?php

namespace App\Console\Commands;

use App\Models\EstadoInscripcion;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Queries\RegistroEntradaQuery;
use App\Support\Inquilino;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Para probar la cámara del registro de entrada mientras no existan los gafetes (módulo 7): una página con los QR de
 * algunas inscripciones de demostración. Solo en local, porque el token es una credencial (RN-45).
 */
class QrDeDemostracion extends Command
{
    protected $signature = 'convoca:qr-demo {--organizacion=demo-estandar : Slug de la organización}';

    protected $description = 'Genera una página con códigos QR de inscripciones para probar la cámara (solo local)';

    private const ARCHIVO = 'qr-demo.html';

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('Este comando solo corre en local: los códigos son credenciales.');

            return self::FAILURE;
        }

        $organizacion = Organizacion::query()->where('slug', $this->option('organizacion'))->first();

        if ($organizacion === null) {
            $this->error('No existe una organización con ese slug.');

            return self::FAILURE;
        }

        // Unas confirmadas, que entran, y una pendiente, para ver el rechazo.
        $inscripciones = Inquilino::como($organizacion, function () {
            $consulta = fn (int $estado, int $cuantas) => Inscripcion::query()
                ->whereHas('evento', fn ($evento) => $evento->whereIn('id_estado_evento', RegistroEntradaQuery::ESTADOS))
                ->where('id_estado_inscripcion', $estado)
                ->with(['participante', 'evento', 'estado'])
                ->orderBy('id_inscripcion')
                ->limit($cuantas)
                ->get();

            return $consulta(EstadoInscripcion::CONFIRMADA, 3)->concat($consulta(EstadoInscripcion::PENDIENTE, 1));
        });

        if ($inscripciones->isEmpty()) {
            $this->error('No hay inscripciones en eventos Abiertos o Cerrados. Corré InscripcionesDemoSeeder.');

            return self::FAILURE;
        }

        $escritor = new Writer(new ImageRenderer(new RendererStyle(320), new SvgImageBackEnd));
        $tarjetas = $inscripciones->map(fn (Inscripcion $inscripcion) => sprintf(
            '<figure>%s<figcaption><strong>%s</strong><br>%s · %s</figcaption></figure>',
            preg_replace('/^<\?xml.*?\?>/', '', $escritor->writeString($inscripcion->codigo_qr)),
            e($inscripcion->participante->nombreCompleto()),
            e($inscripcion->evento->nombre_evento),
            e($inscripcion->estado->nombre_estado_inscripcion),
        ))->implode("\n");

        // Disco privado: el archivo lleva credenciales y no se sirve por la web.
        Storage::disk('local')->put(self::ARCHIVO, "<!DOCTYPE html>\n<meta charset=\"utf-8\"><title>QR de prueba</title>\n{$tarjetas}\n");

        $this->info('Abrí este archivo en la computadora y escaneá desde el teléfono:');
        $this->line(Storage::disk('local')->path(self::ARCHIVO));

        return self::SUCCESS;
    }
}

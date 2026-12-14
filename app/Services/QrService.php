<?php

namespace App\Services;

use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;

/**
 * La imagen del QR de una inscripción (RF-M7-02): codifica el token, no el id. Es un PNG incrustado, que sirve igual
 * en una página y en el PDF del gafete sin escribir ningún archivo: el token es una credencial (RN-45).
 */
class QrService
{
    /** @return string la imagen como `data:image/png;base64,…` */
    public function png(string $codigo, int $lado = 480): string
    {
        return 'data:image/png;base64,'.base64_encode((new Writer(new GDLibRenderer($lado, 4)))->writeString($codigo));
    }
}

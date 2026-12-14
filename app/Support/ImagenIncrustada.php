<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/** Una imagen del disco público como `data:`, para los PDF: el generador no sale a buscar archivos por la red. */
final class ImagenIncrustada
{
    public static function dePublico(?string $ruta): ?string
    {
        $disco = Storage::disk('public');

        if ($ruta === null || ! $disco->exists($ruta)) {
            return null;
        }

        return 'data:'.$disco->mimeType($ruta).';base64,'.base64_encode($disco->get($ruta));
    }
}

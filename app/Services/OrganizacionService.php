<?php

namespace App\Services;

use App\Models\Organizacion;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

class OrganizacionService
{
    /** Carpeta del disco `public` donde viven los logos. */
    public const CARPETA_LOGOS = 'logos';

    /**
     * Crea una organización con datos ya validados. El actor lo asigna ModelBase.
     *
     * El logo se guarda con el nombre que genera el sistema (RNF-10), nunca el
     * original, y solo si la organización se crea: si el insert falla, el archivo
     * se borra para no dejar huérfanos.
     *
     * @param  array<string, mixed>  $datos  Los datos validados; puede traer `logo` (UploadedFile).
     */
    public function crear(array $datos): Organizacion
    {
        $logo = $datos['logo'] ?? null;
        unset($datos['logo']);

        $ruta = $logo instanceof UploadedFile ? $this->guardarLogo($logo) : null;

        try {
            return Organizacion::create($datos + ['logo_path' => $ruta]);
        } catch (Throwable $error) {
            if ($ruta !== null) {
                Storage::disk('public')->delete($ruta);
            }

            throw $error;
        }
    }

    /**
     * Guarda el logo en el disco `public` con un nombre aleatorio. La extensión
     * sale del contenido del archivo, no del nombre que trajo el cliente.
     */
    private function guardarLogo(UploadedFile $logo): string
    {
        return $logo->store(self::CARPETA_LOGOS, 'public');
    }
}

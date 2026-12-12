<?php

namespace App\Services;

use App\Enums\Rol;
use App\Exceptions\ReglaDeNegocio;
use App\Models\Organizacion;
use App\Models\User;
use App\Support\Inquilino;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class OrganizacionService
{
    /** Carpeta del disco `public` donde viven los logos. */
    public const CARPETA_LOGOS = 'logos';

    /**
     * Crea una organización con datos ya validados, junto con su primer Administrador de organización
     * (RN-29), en la misma transacción: si falla el usuario, no queda la organización. El actor lo asigna
     * ModelBase.
     *
     * El usuario se crea con `UserService::crear` dentro de `Inquilino::como()` de la organización nueva:
     * su `id_organizacion` sale de ahí, nunca de la petición, y el rol se otorga en el equipo de esa
     * organización. Solo al crear: editar no toca usuarios y restaurar de la papelera no los recrea.
     *
     * El logo se guarda con el nombre que genera el sistema (RNF-10), nunca el
     * original, y solo si la organización se crea: si el insert falla, el archivo
     * se borra para no dejar huérfanos.
     *
     * @param  array<string, mixed>  $datos  Los datos validados: `admin_name`, `admin_username` y `admin_password` del primer administrador; puede traer `logo` (UploadedFile).
     */
    public function crear(array $datos): Organizacion
    {
        $logo = $datos['logo'] ?? null;
        $administrador = [
            'name' => $datos['admin_name'],
            'username' => $datos['admin_username'],
            'password' => $datos['admin_password'],
        ];
        unset($datos['logo'], $datos['admin_name'], $datos['admin_username'], $datos['admin_password']);

        $ruta = $logo instanceof UploadedFile ? $this->guardarLogo($logo) : null;

        try {
            return DB::transaction(function () use ($datos, $ruta, $administrador): Organizacion {
                $organizacion = new Organizacion($datos);
                $organizacion->logo_path = $ruta;
                $organizacion->save();

                Inquilino::como($organizacion, fn (): User => app(UserService::class)->crear($administrador, [Rol::AdministradorOrganizacion->value]));

                return $organizacion;
            });
        } catch (Throwable $error) {
            if ($ruta !== null) {
                Storage::disk('public')->delete($ruta);
            }

            throw $error;
        }
    }

    /**
     * Actualiza una organización con datos ya validados. El actor lo asigna
     * ModelBase en `updated_by`; `created_by` no se toca.
     *
     * Un logo nuevo reemplaza al anterior y `quitar_logo` lo elimina. El archivo
     * viejo se borra solo cuando el cambio ya quedó en la base: si el update
     * falla, el logo anterior sigue intacto y el nuevo se descarta.
     *
     * @param  array<string, mixed>  $datos  Los datos validados; puede traer `logo` (UploadedFile) o `quitar_logo`.
     */
    public function actualizar(Organizacion $organizacion, array $datos): Organizacion
    {
        $logo = $datos['logo'] ?? null;
        $quitar = (bool) ($datos['quitar_logo'] ?? false);
        unset($datos['logo'], $datos['quitar_logo']);

        $anterior = $organizacion->logo_path;
        $nueva = $logo instanceof UploadedFile ? $this->guardarLogo($logo) : null;

        $organizacion->fill($datos);

        if ($nueva !== null) {
            $organizacion->logo_path = $nueva;
        } elseif ($quitar) {
            $organizacion->logo_path = null;
        }

        try {
            $organizacion->save();
        } catch (Throwable $error) {
            if ($nueva !== null) {
                Storage::disk('public')->delete($nueva);
            }

            throw $error;
        }

        if ($anterior !== null && $anterior !== $organizacion->logo_path) {
            Storage::disk('public')->delete($anterior);
        }

        return $organizacion;
    }

    /**
     * Manda la organización a la papelera. No toca nada más: sus datos, su logo
     * y su slug se conservan. El slug sigue reservado: es la URL pública y no se
     * libera aunque la organización esté borrada.
     */
    public function eliminar(Organizacion $organizacion): void
    {
        $organizacion->delete();
    }

    /**
     * Saca la organización de la papelera. Su plan y su tarifa tienen que estar
     * activos: no se restaura una organización cobrada con un plan o una tarifa
     * que ya no existen (RN-09).
     */
    public function restaurar(Organizacion $organizacion): Organizacion
    {
        if ($organizacion->plan->trashed()) {
            throw new ReglaDeNegocio("No se puede restaurar: su plan «{$organizacion->plan->nombre_plan}» está en la papelera. Restaurá el plan primero.");
        }

        if ($organizacion->tarifa()?->trashed() !== false) {
            throw new ReglaDeNegocio("No se puede restaurar: el plan «{$organizacion->plan->nombre_plan}» ya no ofrece la modalidad «{$organizacion->modalidad->nombre_modalidad}». Restaurá la tarifa primero.");
        }

        $organizacion->restore();

        return $organizacion;
    }

    /**
     * Activa o suspende una organización. Devuelve falso si ya estaba en ese
     * estado: no escribe nada, así que `updated_by` no se mueve por un clic repetido.
     */
    public function cambiarEstado(Organizacion $organizacion, bool $activa): bool
    {
        if ($organizacion->activa === $activa) {
            return false;
        }

        $organizacion->update(['activa' => $activa]);

        return true;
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

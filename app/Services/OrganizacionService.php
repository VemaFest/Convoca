<?php

namespace App\Services;

use App\Enums\Rol;
use App\Exceptions\ReglaDeNegocio;
use App\Models\Organizacion;
use App\Models\Plan;
use App\Models\PlanTarifa;
use App\Models\User;
use App\Support\Bloqueo;
use App\Support\ContrasenaTemporal;
use App\Support\Inquilino;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;
use Throwable;

class OrganizacionService
{
    /** Carpeta del disco `public` donde viven los logos. */
    public const CARPETA_LOGOS = 'logos';

    /** RN-31: lo que se le agrega al slug para proponer el usuario del primer administrador. */
    public const SUFIJO_ADMINISTRADOR = '-admin';

    /** Largo de `users.username`. */
    private const LARGO_USUARIO = 50;

    /**
     * RN-31: el usuario del primer administrador que se deriva del slug (`fihnec` → `fihnec-admin`). La parte del slug
     * se recorta para que con el sufijo quepa en `users.username`, sin dejar un guion colgando antes del sufijo.
     */
    public static function usuarioDelAdministrador(string $slug): string
    {
        $parte = substr($slug, 0, self::LARGO_USUARIO - strlen(self::SUFIJO_ADMINISTRADOR));

        return rtrim($parte, '-').self::SUFIJO_ADMINISTRADOR;
    }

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
     * @param  array<string, mixed>  $datos  Los datos validados: `admin_name` del primer administrador; `admin_username` vacío o ausente se deriva del slug (RN-31); puede traer `logo` (UploadedFile).
     * @param  string|null  $password  La contraseña del administrador; nula (lo normal) = se genera (RN-32). Solo el
     *                                 seeder de demostración la fija. Nunca sale de la petición.
     */
    public function crear(array $datos, #[SensitiveParameter] ?string $password = null): OrganizacionCreada
    {
        $password ??= ContrasenaTemporal::generar();
        $logo = $datos['logo'] ?? null;
        $administrador = [
            'name' => $datos['admin_name'],
            'username' => filled($datos['admin_username'] ?? null) ? $datos['admin_username'] : self::usuarioDelAdministrador($datos['slug']),
            'password' => $password,
        ];
        unset($datos['logo'], $datos['admin_name'], $datos['admin_username']);

        $ruta = $logo instanceof UploadedFile ? $this->guardarLogo($logo) : null;

        try {
            $organizacion = DB::transaction(function () use ($datos, $ruta, $administrador): Organizacion {
                $organizacion = new Organizacion($datos);
                $organizacion->logo_path = $ruta;
                $this->exigirTarifaVigente($organizacion);
                $organizacion->save();

                Inquilino::como($organizacion, fn (): User => app(UserService::class)->crear($administrador, [Rol::AdministradorOrganizacion->value]));

                return $organizacion;
            });

            return new OrganizacionCreada($organizacion, $administrador['username'], $password);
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
            DB::transaction(function () use ($organizacion): void {
                // Conservar el par que ya tenía no es entrar en él: solo se vuelve a ver si cambia.
                if ($organizacion->isDirty(['id_plan', 'id_modalidad'])) {
                    $this->exigirTarifaVigente($organizacion);
                }

                $organizacion->save();
            });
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
        return Bloqueo::sobre([$organizacion->plan], function () use ($organizacion): Organizacion {
            if ($organizacion->plan->trashed()) {
                throw new ReglaDeNegocio("No se puede restaurar: su plan «{$organizacion->plan->nombre_plan}» está en la papelera. Restaurá el plan primero.");
            }

            if (($tarifa = $organizacion->tarifa()) !== null) {
                Bloqueo::tomar($tarifa);
            }

            if ($tarifa?->trashed() !== false) {
                throw new ReglaDeNegocio("No se puede restaurar: el plan «{$organizacion->plan->nombre_plan}» ya no ofrece la modalidad «{$organizacion->modalidad->nombre_modalidad}». Restaurá la tarifa primero.");
            }

            $organizacion->restore();

            return $organizacion;
        });
    }

    /**
     * RN-09: el plan y su tarifa siguen activos. El formulario ya lo comprobó, pero pudieron borrarse después: se
     * vuelve a ver bajo el mismo bloqueo que toma quien los borra. Plan antes que tarifa (orden de Bloqueo).
     *
     * @throws ValidationException
     */
    private function exigirTarifaVigente(Organizacion $organizacion): void
    {
        if (Bloqueo::vigente(Plan::query()->whereKey($organizacion->id_plan)) === null) {
            throw ValidationException::withMessages(['id_plan' => 'Ese plan ya no está disponible. Elegí otro.']);
        }

        $tarifa = PlanTarifa::query()->where('id_plan', $organizacion->id_plan)->where('id_modalidad', $organizacion->id_modalidad);

        if (Bloqueo::vigente($tarifa) === null) {
            throw ValidationException::withMessages(['id_modalidad' => 'Esa tarifa ya no está disponible. Elegí otra.']);
        }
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

<?php

namespace App\Models;

use App\Support\ActorDelPortal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use LogicException;

/**
 * Clase base de todas las entidades de negocio.
 *
 * Aporta borrado suave y auditoría automática: guarda quién creó el registro,
 * quién lo editó por última vez y quién lo borró. Son los últimos responsables,
 * no un historial completo de eventos.
 *
 * El actor sale siempre de Auth::id() (sesión web o token Sanctum). Nunca se
 * acepta desde la petición del cliente, por eso los tres campos no son fillable. La única escritura sin usuario es
 * la del portal público, que firma con `ActorDelPortal::ID`.
 * User no hereda de esta clase: sigue siendo Authenticatable.
 */
abstract class ModelBase extends Model
{
    use SoftDeletes;

    /**
     * Identificador del usuario autenticado que realiza la escritura.
     *
     * @throws LogicException si no hay un actor autenticado.
     */
    protected static function actorId(): int
    {
        if (ActorDelPortal::activo()) {
            return ActorDelPortal::ID; // el portal público no tiene usuario, aunque el navegador traiga sesión.
        }

        $id = Auth::id();

        if ($id === null) {
            throw new LogicException('Se requiere un actor autenticado para auditar.');
        }

        return (int) $id;
    }

    /**
     * Registra los eventos de auditoría. Un hijo que sobrescriba este método
     * debe llamar a parent::booted().
     */
    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            $model->created_by = static::actorId();
            $model->updated_by = null;
            $model->deleted_by = null;
            $model->deleted_at = null;
        });

        static::updating(function (self $model): void {
            $model->updated_by = static::actorId();
        });

        static::deleting(function (self $model): void {
            if ($model->isForceDeleting()) {
                throw new LogicException('Solo se permite borrado suave.');
            }

            $model->deleted_by = static::actorId();
            $model->saveQuietly();
        });

        static::restoring(function (self $model): void {
            static::actorId();
            $model->deleted_by = null;
        });
    }
}

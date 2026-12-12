<?php

namespace App\Support;

use App\Models\Organizacion;
use App\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;

/**
 * El inquilino: la organización dentro de la cual se trabaja. Es la única fuente
 * que lee el Global Scope (CLAUDE.md §3.1), así que toda pantalla con dueño tiene
 * siempre un inquilino y ninguna validación necesita saber quién es el usuario.
 *
 * Se resuelve, en este orden:
 *
 * 1. Uno fijado en código con `como()`: el portal público por slug, los trabajos
 *    en cola y las pruebas. Nunca sale de la petición.
 * 2. La organización del usuario (`users.id_organizacion`).
 * 3. Si el usuario es Superadministrador: la organización en la que «actúa»,
 *    guardada en la sesión por `entrar()`. Se revalida en cada petición: la
 *    organización tiene que existir y quien la guarda tiene que seguir siendo
 *    Superadministrador.
 *
 * Sin nada de lo anterior no hay inquilino y el scope falla cerrado.
 *
 * Es un singleton por petición (`scoped`): no guarda estado entre peticiones.
 */
class Inquilino
{
    public const SESION = 'inquilino_actuando';

    /** @var array<int, int> */
    private array $fijados = [];

    private int $entreOrganizaciones = 0;

    /** @var array{0: int|string|null, 1: ?Organizacion}|null */
    private ?array $memoActuando = null;

    public static function actual(): self
    {
        return app(self::class);
    }

    /** El id del inquilino, o null si no hay. */
    public static function id(): ?int
    {
        return self::actual()->resolver();
    }

    /**
     * Ejecuta el cierre con un inquilino fijado. El scope filtra por esa
     * organización aunque el usuario sea Superadministrador.
     *
     * @template T
     *
     * @param  Closure(): T  $cierre
     * @return T
     */
    public static function como(Organizacion|int $organizacion, Closure $cierre): mixed
    {
        $inquilino = self::actual();
        $inquilino->fijados[] = $organizacion instanceof Organizacion ? $organizacion->getKey() : $organizacion;
        self::olvidarRolesCargados();

        try {
            return $cierre();
        } finally {
            array_pop($inquilino->fijados);
            self::olvidarRolesCargados();
        }
    }

    /**
     * Ejecuta el cierre sin el filtro de organización, para las vistas entre
     * organizaciones del Superadministrador (el listado de organizaciones y el
     * panel de la plataforma). Es la única puerta: solo la abre un
     * Superadministrador y es el único lugar donde se quita el scope.
     *
     * @template T
     *
     * @param  Closure(): T  $cierre
     * @return T
     *
     * @throws AuthorizationException
     */
    public static function entreOrganizaciones(Closure $cierre): mixed
    {
        $inquilino = self::actual();

        if (! (Auth::user()?->esSuperadministrador())) {
            throw new AuthorizationException('Solo el Superadministrador puede consultar entre organizaciones.');
        }

        $inquilino->entreOrganizaciones++;

        try {
            return $cierre();
        } finally {
            $inquilino->entreOrganizaciones--;
        }
    }

    public static function sinRestriccion(): bool
    {
        return self::actual()->entreOrganizaciones > 0;
    }

    /** La organización en la que actúa el Superadministrador, para el aviso del layout. */
    public static function actuandoComo(): ?Organizacion
    {
        return self::actual()->organizacionActuando();
    }

    /**
     * El Superadministrador entra a trabajar dentro de una organización.
     *
     * @throws AuthorizationException
     */
    public static function entrar(Organizacion $organizacion): void
    {
        $usuario = Auth::user();

        if (! $usuario?->esSuperadministrador()) {
            throw new AuthorizationException('Solo el Superadministrador puede actuar dentro de una organización.');
        }

        session()->put(self::SESION, $organizacion->getKey());
        self::actual()->memoActuando = null;
        self::olvidarRolesCargados();

        Auditoria::registrar('inquilino.entrar', $usuario, $organizacion);
    }

    public static function salir(): void
    {
        $organizacion = self::actuandoComo();
        $usuario = Auth::user();

        session()->forget(self::SESION);
        self::actual()->memoActuando = null;
        self::olvidarRolesCargados();

        if ($organizacion !== null && $usuario !== null) {
            Auditoria::registrar('inquilino.salir', $usuario, $organizacion);
        }
    }

    /**
     * Los roles y permisos que Spatie dejó cargados en el usuario son de UN equipo.
     * Al cambiar de inquilino se descartan para que se vuelvan a resolver en el nuevo.
     */
    private static function olvidarRolesCargados(): void
    {
        $usuario = Auth::user();

        if ($usuario instanceof User) {
            $usuario->unsetRelation('roles')->unsetRelation('permissions');
        }
    }

    private function resolver(): ?int
    {
        if ($this->fijados !== []) {
            return end($this->fijados);
        }

        /** @var User|null $usuario */
        $usuario = Auth::user();

        if ($usuario === null) {
            return null;
        }

        if ($usuario->id_organizacion !== null) {
            return (int) $usuario->id_organizacion;
        }

        return $this->organizacionActuando()?->getKey();
    }

    private function organizacionActuando(): ?Organizacion
    {
        /** @var User|null $usuario */
        $usuario = Auth::user();

        if ($usuario === null || ! $usuario->esSuperadministrador() || ! app()->bound('session.store') || ! request()->hasSession()) {
            return null;
        }

        $id = session(self::SESION);

        if ($this->memoActuando !== null && $this->memoActuando[0] === $id) {
            return $this->memoActuando[1];
        }

        $organizacion = $id === null ? null : Organizacion::find($id);

        if ($id !== null && $organizacion === null) {
            session()->forget(self::SESION); // la organización se borró: se sale sola
        }

        $this->memoActuando = [$id, $organizacion];

        return $organizacion;
    }
}

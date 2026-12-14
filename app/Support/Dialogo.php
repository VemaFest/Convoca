<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Arr;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Servidor del diálogo (mejora progresiva de los formularios y las confirmaciones).
 *
 * Una pantalla de formulario es una página; con JavaScript, `resources/js/dialogo.js` la pide con la cabecera
 * `X-Dialogo` (cuyo valor es la ruta de esa misma pantalla) y la muestra dentro de un `<dialog>`. Este archivo
 * concentra lo que el servidor hace distinto cuando llega esa cabecera, para que no se repita en cada entidad:
 *
 *  - {@see layout()}: la vista extiende `layouts.dialogo` (solo el fragmento) en lugar de `layouts.app`.
 *  - {@see responderValidacion()}: una validación fallida devuelve el MISMO fragmento, ya dibujado con sus errores y
 *    los valores escritos, con código 422. Sin esto sería una redirección, y el JS toma toda redirección por una
 *    sesión expirada.
 *  - `App\Http\Middleware\ResponderEnDialogo` convierte el éxito (una redirección con mensaje) en un 204.
 *  - {@see panel()}: la excepción al 204, para el éxito que tiene algo que mostrar una sola vez.
 *
 * Las confirmaciones (Eliminar, Suspender) usan el mismo mecanismo: son pantallas GET con su sección `dialogo`; su envío
 * es el DELETE o PATCH de siempre. No pasan por `responderValidacion()` porque no tienen formulario que corregir.
 *
 * Sin la cabecera nada de esto actúa: la página, la redirección y el mensaje flash son los de siempre.
 */
final class Dialogo
{
    public const CABECERA = 'X-Dialogo';

    /** La página donde se abrió el diálogo no tiene una lista que refrescar: tras el éxito se navega (ver ResponderEnDialogo). */
    public const CABECERA_SIN_LISTA = 'X-Dialogo-Sin-Lista';

    /** Marca la respuesta de un éxito que trae un panel que mostrar, en lugar de cerrar el diálogo (ver panel()). */
    public const CABECERA_PANEL = 'X-Dialogo-Panel';

    /** Clave de sesión (flash): tras guardar hay que ir a la página de destino aunque haya una lista detrás. */
    public const NAVEGAR = 'dialogo_navegar';

    /** Clave de sesión (flash) con los campos de contraseña que se vaciaron; la lee `<x-ui.field>`. */
    public const VACIADOS = 'campos_vaciados';

    /** Acciones de controlador que son una pantalla de formulario: las únicas que se vuelven a dibujar con errores. */
    private const PANTALLAS_DE_FORMULARIO = ['create', 'edit', 'password'];

    /** Campos que nunca se devuelven escritos al formulario, igual que el manejador de Laravel (`$dontFlash`). */
    private const NO_REFLEJAR = ['current_password', 'password', 'password_confirmation'];

    /**
     * Deja dicho qué campos de contraseña venían escritos y NO se devuelven al formulario (NO_REFLEJAR), para que
     * `<x-ui.field>` le avise a la persona junto al campo que se vaciaron a propósito. Sin el aviso, quien corrige lo que ve
     * y vuelve a guardar choca otra vez con la contraseña vacía y el formulario parece no responder.
     *
     * Vale igual con y sin diálogo: es consecuencia de no reflejar, no del diálogo. Se guarda como flash, que dura
     * hasta la pantalla siguiente (el fragmento del 422 o la página tras la redirección).
     */
    public static function recordarVaciados(Request $peticion): void
    {
        if (! $peticion->hasSession()) {
            return;
        }

        $vaciados = array_values(array_filter(self::NO_REFLEJAR, fn (string $campo) => $peticion->filled($campo)));

        if ($vaciados !== []) {
            $peticion->session()->flash(self::VACIADOS, $vaciados);
        }
    }

    public static function pide(?Request $peticion = null): bool
    {
        return ($peticion ?? request())->hasHeader(self::CABECERA);
    }

    /** El layout que debe extender una pantalla que también se muestra en el diálogo. */
    public static function layout(): string
    {
        return self::pide() ? 'layouts.dialogo' : 'layouts.app';
    }

    /**
     * Éxito que trae un panel: la vista es la respuesta del propio envío (200), no una redirección. Es para lo que se
     * muestra una sola vez (RN-32): no queda en la sesión ni hay ruta que lo vuelva a dar, y `no-store` impide que el
     * navegador lo guarde. Con el diálogo, el mensaje de éxito viaja en la cabecera como en un 204; sin JavaScript la
     * página con el panel ya lo dice.
     */
    public static function panel(View $vista, string $mensaje): Response
    {
        $cabeceras = ['Cache-Control' => 'no-store'];

        if (self::pide()) {
            $cabeceras += [self::CABECERA_PANEL => '1', 'X-Dialogo-Tipo' => 'ok', 'X-Dialogo-Mensaje' => rawurlencode($mensaje)];
        }

        return response($vista, 200, $cabeceras);
    }

    /**
     * Respuesta de una validación fallida cuando la petición viene del diálogo: la pantalla de formulario de donde
     * salió, con sus errores y sus valores, y código 422. Devuelve null (y entonces corre la respuesta de siempre)
     * si la petición no es del diálogo o si la ruta indicada no es de confianza.
     *
     * La pantalla se ejecuta con su acción de controlador, SIN volver a pasar por el middleware de su ruta: ya pasó
     * la de la petición en curso. Por eso solo se acepta una ruta GET del MISMO controlador y con EXACTAMENTE el mismo
     * middleware; así un valor falso en la cabecera no puede servir para saltarse el de otra ruta.
     */
    public static function responderValidacion(ValidationException $excepcion, Request $peticion): ?Response
    {
        $ruta = self::rutaDeConfianza($peticion);
        if ($ruta === null || ! $peticion->hasSession()) {
            return null;
        }

        [$destino, $url] = $ruta;

        // Lo que haría la redirección de siempre: dejar los errores y los valores en la sesión, para esta pantalla.
        redirect()->back()
            ->withInput(Arr::except($peticion->input(), self::NO_REFLEJAR))
            ->withErrors($excepcion->errors(), $excepcion->errorBag);

        // Con el esquema y el host de la petición REAL: una ruta relativa tomaría `http://localhost` y la pantalla se dibujaría
        // con el `action` de otro origen (otro host o el puerto 80), que el JS descarta con razón y deja el botón sin efecto.
        $interna = Request::create($peticion->getSchemeAndHttpHost().$url, 'GET', server: ['HTTP_X_DIALOGO' => $url, 'HTTP_ACCEPT' => 'text/html']);
        $interna->setLaravelSession($peticion->session());
        $interna->setUserResolver($peticion->getUserResolver());
        $interna->setRouteResolver(fn () => $destino);
        $destino->bind($interna);

        /** @var Router $router */
        $router = app('router');
        $router->substituteBindings($destino);
        $router->substituteImplicitBindings($destino);

        $anterior = app('request');
        app()->instance('request', $interna);

        try {
            // `$errors` lo comparte el middleware de la sesión al INICIO de la petición, antes de este error.
            view()->share('errors', $peticion->session()->get('errors') ?: new ViewErrorBag);

            return $router->toResponse($interna, $destino->run())->setStatusCode(422);
        } catch (HttpExceptionInterface) {
            return null;
        } finally {
            app()->instance('request', $anterior);
            // El fragmento ya mostró los errores y los valores: no quedan para la página siguiente (el flash viviría una petición más).
            $peticion->session()->forget(['errors', '_old_input', self::VACIADOS]);
        }
    }

    /**
     * @return array{0: Route, 1: string}|null
     */
    private static function rutaDeConfianza(Request $peticion): ?array
    {
        $actual = $peticion->route();
        $url = (string) $peticion->header(self::CABECERA);

        // Una ruta de esta aplicación («/planes/create»), nunca otro servidor ni una URL con autoridad.
        if ($actual === null || ! preg_match('#^/(?!/)[^\s\\\\]*$#', $url)) {
            return null;
        }

        try {
            $destino = app('router')->getRoutes()->match(Request::create($peticion->getSchemeAndHttpHost().$url, 'GET')); // mismo host que la real, por consistencia (una ruta con dominio propio lo distingue)
        } catch (HttpExceptionInterface) {
            return null;
        }

        $mismoControlador = $destino->getControllerClass() !== null && $destino->getControllerClass() === $actual->getControllerClass();
        $mismoMiddleware = $destino->gatherMiddleware() == $actual->gatherMiddleware();
        $esFormulario = in_array($destino->getActionMethod(), self::PANTALLAS_DE_FORMULARIO, true);

        return $mismoControlador && $mismoMiddleware && $esFormulario ? [$destino, $url] : null;
    }
}

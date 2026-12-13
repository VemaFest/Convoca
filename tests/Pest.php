<?php

use App\Models\Organizacion;
use App\Models\User;
use App\Support\Inquilino;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

// Las de dos conexiones confirman sus datos de verdad: no pueden ir dentro de la transacción de RefreshDatabase.
require_once __DIR__.'/Concurrencia/Ayuda.php';

pest()->extend(TestCase::class)
    ->use(DatabaseTruncation::class)
    ->beforeEach(fn () => prepararOtraConexion())
    // La siguiente prueba normal reconstruye la base: acá quedan filas confirmadas de verdad.
    ->afterAll(fn () => RefreshDatabaseState::$migrated = false)
    ->in('Concurrencia');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * La prueba de aislamiento de una entidad con dueño (CLAUDE.md §3.1: cada entidad
 * nueva lleva la suya). Se invoca desde el archivo de pruebas de la entidad:
 *
 *     aislamientoDeEntidadConDueno('TipoEvento', TipoEvento::class, fn (Organizacion $o) => TipoEvento::factory()->deOrganizacion($o)->create());
 *
 * Arma dos organizaciones, un usuario de cada una y un Superadministrador, y
 * comprueba que nadie ve ni toca lo de la otra: por consulta, por URL (404, no
 * 403) y por API, y que ni un header ni un parámetro cambian el inquilino.
 *
 * @param  class-string<Model>  $modelo
 * @param  Closure(Organizacion): Model  $crear  crea un registro en esa organización
 */
function aislamientoDeEntidadConDueno(string $titulo, string $modelo, Closure $crear): void
{
    describe("aislamiento de $titulo entre organizaciones", function () use ($modelo, $crear) {
        beforeEach(function () use ($modelo, $crear) {
            $this->superadmin = User::factory()->superadministrador()->create();
            $this->actingAs($this->superadmin);

            $this->orgA = Organizacion::factory()->create(['nombre_organizacion' => 'Org A', 'slug' => 'org-a']);
            $this->orgB = Organizacion::factory()->create(['nombre_organizacion' => 'Org B', 'slug' => 'org-b']);
            $this->usuarioA = User::factory()->deOrganizacion($this->orgA)->create();
            $this->usuarioB = User::factory()->deOrganizacion($this->orgB)->create();

            $this->deA = $crear($this->orgA);
            $this->deB = $crear($this->orgB);
            $this->clave = $this->deA->getKeyName();

            // Rutas de prueba con el mismo binding que usará la gestión real: la consulta del modelo, con su scope.
            Route::bind('registro_de_prueba', fn ($valor) => (new $modelo)->resolveRouteBinding($valor) ?? abort(404));
            Route::middleware(['web', 'auth', 'inquilino'])->group(function () {
                Route::get('/_aislamiento/{registro_de_prueba}', fn ($registro_de_prueba) => response()->json(['id' => $registro_de_prueba->getKey()]));
                Route::delete('/_aislamiento/{registro_de_prueba}', function ($registro_de_prueba) {
                    $registro_de_prueba->delete();

                    return response()->noContent();
                });
            });
            Route::middleware(['api', 'auth:sanctum', 'inquilino'])->get('/api/_aislamiento/{registro_de_prueba}', fn ($registro_de_prueba) => response()->json(['id' => $registro_de_prueba->getKey()]));
            Route::getRoutes()->refreshNameLookups();

            auth()->logout();
        });

        test('cada usuario ve solo los registros de su organización', function () use ($modelo) {
            $this->actingAs($this->usuarioA);
            expect($modelo::count())->toBe(1)
                ->and($modelo::pluck($this->clave)->all())->toBe([$this->deA->getKey()])
                ->and($modelo::find($this->deB->getKey()))->toBeNull()
                ->and($modelo::whereKey($this->deB->getKey())->exists())->toBeFalse()
                ->and($modelo::where($this->clave, '>', 0)->count())->toBe(1);

            $this->actingAs($this->usuarioB);
            expect($modelo::pluck($this->clave)->all())->toBe([$this->deB->getKey()])
                ->and($modelo::find($this->deA->getKey()))->toBeNull();
        });

        test('el aislamiento alcanza a los borrados y a las consultas con orWhere', function () use ($modelo) {
            $this->actingAs($this->usuarioA);
            $this->deA->delete();

            expect($modelo::withTrashed()->count())->toBe(1)
                ->and($modelo::onlyTrashed()->pluck($this->clave)->all())->toBe([$this->deA->getKey()])
                ->and($modelo::where($this->clave, $this->deA->getKey())->orWhere($this->clave, $this->deB->getKey())->withTrashed()->count())->toBe(1);
        });

        test('sin usuario y sin inquilino no se ve nada, y queda rastro en el log', function () use ($modelo) {
            auth()->logout();
            Log::spy();

            expect($modelo::count())->toBe(0)->and($modelo::find($this->deA->getKey()))->toBeNull();

            Log::shouldHaveReceived('warning')->atLeast()->once();
        });

        test('el Superadministrador sin organización elegida no ve nada: no hay inquilino', function () use ($modelo) {
            $this->actingAs($this->superadmin);
            Log::spy();

            expect($modelo::count())->toBe(0);

            Log::shouldHaveReceived('warning')->atLeast()->once();
        });

        test('el Superadministrador que entra a una organización ve solo esa', function () use ($modelo) {
            $this->actingAs($this->superadmin);

            $this->withSession([Inquilino::SESION => $this->orgA->id_organizacion])->get(route('inicio'));
            expect(Inquilino::como($this->orgA, fn () => $modelo::pluck($this->clave)->all()))->toBe([$this->deA->getKey()])
                ->and(Inquilino::como($this->orgB, fn () => $modelo::pluck($this->clave)->all()))->toBe([$this->deB->getKey()]);
        });

        test('entre organizaciones solo lo abre un Superadministrador', function () use ($modelo) {
            $this->actingAs($this->superadmin);
            expect(Inquilino::entreOrganizaciones(fn () => $modelo::count()))->toBe(2);

            $this->actingAs($this->usuarioA);
            expect(fn () => Inquilino::entreOrganizaciones(fn () => $modelo::count()))->toThrow(AuthorizationException::class);
            expect($modelo::count())->toBe(1);
        });

        test('por URL, un registro de la otra organización da 404 y el propio 200', function () {
            $this->actingAs($this->usuarioA);

            $this->get('/_aislamiento/'.$this->deA->getKey())->assertOk()->assertJsonPath('id', $this->deA->getKey());
            $this->get('/_aislamiento/'.$this->deB->getKey())->assertNotFound();
            $this->delete('/_aislamiento/'.$this->deB->getKey())->assertNotFound();

            expect(Inquilino::como($this->orgB, fn () => $this->deB->fresh()))->not->toBeNull()
                ->and(Inquilino::como($this->orgB, fn () => $this->deB->fresh()->trashed()))->toBeFalse();
        });

        test('por API, un registro de la otra organización da 404 y el propio 200', function () {
            Sanctum::actingAs($this->usuarioA);

            $this->getJson('/api/_aislamiento/'.$this->deA->getKey())->assertOk();
            $this->getJson('/api/_aislamiento/'.$this->deB->getKey())->assertNotFound();
        });

        test('el Superadministrador sin organización recibe la invitación a entrar, no una pantalla vacía', function () {
            $this->actingAs($this->superadmin);

            $this->get('/_aislamiento/'.$this->deA->getKey())->assertRedirect(route('organizaciones.index'))->assertSessionHas('aviso');

            Sanctum::actingAs($this->superadmin);
            $this->getJson('/api/_aislamiento/'.$this->deA->getKey())->assertStatus(409);
        });

        test('el inquilino no se toma de un header, de la consulta ni del cuerpo', function () {
            $this->actingAs($this->usuarioA);
            $otra = $this->deB->getKey();
            $cabeceras = ['X-Organizacion' => $this->orgB->id_organizacion, 'X-Inquilino' => $this->orgB->id_organizacion, 'X-Id-Organizacion' => $this->orgB->id_organizacion];

            $this->get('/_aislamiento/'.$otra.'?id_organizacion='.$this->orgB->id_organizacion.'&organizacion='.$this->orgB->id_organizacion, $cabeceras)->assertNotFound();
            $this->call('GET', '/_aislamiento/'.$otra, ['id_organizacion' => $this->orgB->id_organizacion], [], [], ['HTTP_X_ORGANIZACION' => $this->orgB->id_organizacion])->assertNotFound();

            // Ni siquiera para el Superadministrador: sin entrar a una organización, un header no lo hace entrar.
            $this->actingAs($this->superadmin);
            $this->get('/_aislamiento/'.$this->deA->getKey(), $cabeceras)->assertRedirect(route('organizaciones.index'));
        });

        test('la organización de un registro se fija al crear y no se cambia después', function () use ($modelo) {
            $this->actingAs($this->superadmin);

            // Sin inquilino no se crea.
            expect(fn () => $modelo::factory()->raw() && (new $modelo)->forceFill(['id_organizacion' => $this->orgA->id_organizacion])->save())->toThrow(LogicException::class);

            // En una organización distinta de la del inquilino, tampoco.
            expect(fn () => Inquilino::como($this->orgA, function () use ($modelo) {
                $registro = new $modelo;
                $registro->id_organizacion = $this->orgB->id_organizacion;
                $registro->save();
            }))->toThrow(LogicException::class);

            // Una vez creado, no se cambia.
            expect(fn () => Inquilino::como($this->orgA, function () {
                $this->deA->id_organizacion = $this->orgB->id_organizacion;
                $this->deA->save();
            }))->toThrow(LogicException::class);

            expect(Inquilino::como($this->orgA, fn () => $this->deA->fresh()->id_organizacion))->toBe($this->orgA->id_organizacion);
        });

        test('al crear dentro de una organización, el registro queda en ella', function () use ($crear) {
            $this->actingAs($this->superadmin);
            $nuevo = $crear($this->orgA);

            expect(Inquilino::como($this->orgA, fn () => $nuevo->fresh()->id_organizacion))->toBe($this->orgA->id_organizacion);
        });
    });
}

/**
 * Los datos del primer Administrador que lleva toda creación de organización (RN-29).
 *
 * @return array<string, string>
 */
function datosDelAdministrador(array $cambios = []): array
{
    return array_merge([
        'admin_name' => 'Ana Administradora',
        'admin_username' => 'ana.admin',
    ], $cambios);
}

/**
 * Afirma que cada texto está en la TABLA del listado (`[data-list-region]`) y no en cualquier parte de la
 * página. Un `assertSee` sobre toda la respuesta también acierta con el mensaje flash, con las opciones de
 * un filtro o con un botón del encabezado, y entonces pasa aunque la tabla no lo muestre.
 *
 * Para afirmar ausencia, `assertDontSee` sobre toda la respuesta es más estricto y se sigue usando.
 */
function assertEnLista(TestResponse $respuesta, string ...$textos): TestResponse
{
    $region = regionDelListado($respuesta);

    foreach ($textos as $texto) {
        expect(str_contains($region, e($texto)))->toBeTrue("«{$texto}» no está en la región del listado");
    }

    return $respuesta;
}

/** El HTML de `[data-list-region]`. Falla si la respuesta no tiene un listado. */
function regionDelListado(TestResponse $respuesta): string
{
    $html = $respuesta->getContent();

    expect(preg_match('/<div[^>]*\bdata-list-region\b[^>]*>/', $html, $apertura, PREG_OFFSET_CAPTURE))->toBe(1, 'La respuesta no tiene región de listado');

    $inicio = $apertura[0][1];
    preg_match_all('#<div\b|</div>#', $html, $etiquetas, PREG_OFFSET_CAPTURE, $inicio);
    $nivel = 0;

    foreach ($etiquetas[0] as [$etiqueta, $posicion]) {
        $nivel += $etiqueta === '</div>' ? -1 : 1;

        if ($nivel === 0) {
            return substr($html, $inicio, $posicion + strlen($etiqueta) - $inicio);
        }
    }

    return substr($html, $inicio);
}

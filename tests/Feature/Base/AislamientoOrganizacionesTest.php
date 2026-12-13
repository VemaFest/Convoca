<?php

use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\Sede;
use App\Models\TipoEvento;
use App\Models\User;
use App\Support\Inquilino;
use Illuminate\Support\Facades\Route;

/**
 * La prueba más importante del proyecto: ninguna organización ve ni toca los
 * datos de otra, ni por consulta, ni por URL, ni por API. Cada entidad con dueño
 * (Sede, TipoEvento, Evento, Participante) la invoca con su modelo.
 */
aislamientoDeEntidadConDueno(
    'TipoEvento',
    TipoEvento::class,
    fn (Organizacion $organizacion) => TipoEvento::factory()->deOrganizacion($organizacion)->create(),
);

aislamientoDeEntidadConDueno(
    'Sede',
    Sede::class,
    fn (Organizacion $organizacion) => Sede::factory()->deOrganizacion($organizacion)->create(),
);

aislamientoDeEntidadConDueno(
    'Evento',
    Evento::class,
    fn (Organizacion $organizacion) => Evento::factory()->deOrganizacion($organizacion)->create(),
);

aislamientoDeEntidadConDueno(
    'Participante',
    Participante::class,
    fn (Organizacion $organizacion) => Participante::factory()->deOrganizacion($organizacion)->create(),
);

/**
 * Las tablas con dueño, directo o por herencia. Una consulta que las toque sin
 * pasar por el modelo se salta el Global Scope y los `whereHas`.
 */
const TABLAS_CON_DUENO = [
    'sedes', 'catalogo_tipos_evento', 'eventos', 'participantes',
    'actividades_evento', 'contactos_emergencia', 'inscripciones', 'pagos',
    'asistencias_evento', 'comites_evento', 'comite_miembros', 'tareas_comite',
    // Las vistas no llevan scope: leerlas sueltas mostraría las de todas las organizaciones.
    'vista_inscripciones_saldo', 'vista_eventos_resumen', 'vista_asistencia_evento',
];

/**
 * @return array<int, string> rutas de los archivos de app/ cuyo contenido cumple la condición
 */
function archivosDeAppDonde(Closure $condicion): array
{
    $hallazgos = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path())) as $archivo) {
        if ($archivo->isFile() && str_ends_with($archivo->getFilename(), '.php') && $condicion(file_get_contents($archivo->getPathname()))) {
            $hallazgos[] = str_replace('\\', '/', $archivo->getPathname());
        }
    }

    return $hallazgos;
}

describe('vías de escape del scope', function () {
    // Las listas permitidas están vacías a propósito: añadir un archivo es una decisión que se discute.
    test('withoutGlobalScope no aparece en la aplicación', function () {
        expect(archivosDeAppDonde(fn ($codigo) => (bool) preg_match('/withoutGlobalScopes?\s*\(/', $codigo)))->toBe([]);
    });

    test('DB::table() no toca ninguna tabla con dueño, ni recibe un nombre que no se pueda leer', function () {
        $tablas = implode('|', TABLAS_CON_DUENO);

        expect(archivosDeAppDonde(fn ($codigo) => (bool) preg_match("/DB::table\(\s*['\"](?:$tablas)['\"]/", $codigo)))->toBe([])
            // Una variable o una expresión como nombre de tabla no se puede comprobar: tampoco se permite.
            ->and(archivosDeAppDonde(fn ($codigo) => (bool) preg_match('/DB::table\(\s*(?![\'"])/', $codigo)))->toBe([]);
    });

    test('el SQL a mano y ->from() tampoco nombran una tabla con dueño', function () {
        $tablas = implode('|', TABLAS_CON_DUENO);

        expect(archivosDeAppDonde(fn ($codigo) => (bool) preg_match("/DB::(?:select|statement|insert|update|delete|unprepared|raw)\([^;]*\b(?:$tablas)\b/s", $codigo)))->toBe([])
            ->and(archivosDeAppDonde(fn ($codigo) => (bool) preg_match("/->from\(\s*['\"](?:$tablas)['\"]/", $codigo)))->toBe([]);
    });
});

describe('orden de resolución del inquilino', function () {
    beforeEach(function () {
        $this->superadmin = User::factory()->superadministrador()->create();
        $this->actingAs($this->superadmin);
        $this->orgA = Organizacion::factory()->create();
        $this->orgB = Organizacion::factory()->create();
        $this->usuarioA = User::factory()->deOrganizacion($this->orgA)->create();

        Route::middleware(['web', 'auth'])->get('/_inquilino', fn () => response()->json(['id' => Inquilino::id()]));
        Route::getRoutes()->refreshNameLookups();
        auth()->logout();
    });

    // Invariante: la organización del usuario se resuelve ANTES que la sesión. Si alguien los reordena,
    // la única barrera contra que un usuario de organización actúe como otra es la comprobación de rol
    // en Inquilino::organizacionActuando(); esta prueba cae antes de depender de ella.
    test('un usuario de organización con la clave de sesión apuntando a otra sigue resolviendo la suya', function () {
        $this->actingAs($this->usuarioA)
            ->withSession([Inquilino::SESION => $this->orgB->id_organizacion])
            ->get('/_inquilino')
            ->assertOk()
            ->assertJsonPath('id', $this->orgA->id_organizacion);
    });

    test('el Superadministrador resuelve la organización de la sesión', function () {
        $this->actingAs($this->superadmin)
            ->withSession([Inquilino::SESION => $this->orgB->id_organizacion])
            ->get('/_inquilino')
            ->assertOk()
            ->assertJsonPath('id', $this->orgB->id_organizacion);
    });
});

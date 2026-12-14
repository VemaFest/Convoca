<?php

use App\Enums\Rol;
use App\Models\EstadoEvento;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\Sede;
use App\Models\TipoEvento;
use App\Models\User;
use App\Services\EventoService;
use App\Support\Inquilino;
use Database\Seeders\RolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Gestión de eventos de la organización (RF-M1-04 a RF-M1-07).
 */
beforeEach(function () {
    Storage::fake('public');
    $this->seed(RolesSeeder::class);
    $this->superadmin = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->actingAs($this->superadmin);
    $this->orgA = Organizacion::factory()->create(['nombre_organizacion' => 'Org A', 'slug' => 'org-a']);
    // Lo que se prueba acá no es el límite del plan: se fija sin límite para no heredar el que sortee la fábrica.
    $this->orgA->plan->update(['max_eventos' => null]);
    $this->orgB = Organizacion::factory()->create(['nombre_organizacion' => 'Org B', 'slug' => 'org-b']);
    $this->adminA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->organizadorA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::Organizador)->create();
    $this->registroA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::RegistroEntrada)->create();
    $this->participanteA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::Participante)->create();
    $this->retiroA = TipoEvento::factory()->deOrganizacion($this->orgA)->create(['nombre_tipo_evento' => 'Retiro']);
    $this->retiroB = TipoEvento::factory()->deOrganizacion($this->orgB)->create(['nombre_tipo_evento' => 'Tipo de B']);
    $this->salonA = Sede::factory()->deOrganizacion($this->orgA)->create(['nombre_sede' => 'Salón central']);
    $this->salonB = Sede::factory()->deOrganizacion($this->orgB)->create(['nombre_sede' => 'Salón de B']);
    (new EstadoEvento)->forceFill(['id_estado_evento' => EstadoEvento::BORRADOR, 'nombre_estado_evento' => 'Borrador'])->save();
    Auth::forgetGuards();
});

function eventoValido(array $cambios = []): array
{
    return array_merge([
        'nombre_evento' => 'Retiro anual', 'descripcion' => 'Tres días', 'id_tipo_evento' => test()->retiroA->getKey(),
        'id_sede' => test()->salonA->getKey(), 'fecha_inicio' => '2027-03-10T08:00', 'fecha_fin' => '2027-03-12T17:00',
        'cupo' => '120', 'costo' => '350.50',
    ], $cambios);
}

function filaDeEvento(string $nombre = 'Retiro anual'): ?object
{
    return DB::table('eventos')->where('nombre_evento', $nombre)->first();
}

describe('crear', function () {
    it('el Administrador y el Organizador ven el formulario; los demás roles, no', function (string $propiedad, int $estado) {
        $this->actingAs($this->{$propiedad})->get(route('eventos.create'))->assertStatus($estado);
    })->with([['adminA', 200], ['organizadorA', 200], ['registroA', 403], ['participanteA', 403]]);

    it('un rol sin permiso tampoco crea enviando el formulario', function () {
        $this->actingAs($this->registroA)->post(route('eventos.store'), eventoValido())->assertForbidden();

        expect(filaDeEvento())->toBeNull();
    });

    it('el Superadministrador sin organización en la que actuar es invitado a entrar a una', function () {
        $this->actingAs($this->superadmin)->get(route('eventos.create'))->assertRedirect(route('organizaciones.index'));
    });

    it('los selectores solo ofrecen tipos y sedes activos de la organización (RF-M1-07)', function () {
        $this->actingAs($this->adminA);
        TipoEvento::factory()->deOrganizacion($this->orgA)->create(['nombre_tipo_evento' => 'Tipo borrado'])->delete();
        Sede::factory()->deOrganizacion($this->orgA)->create(['nombre_sede' => 'Sede borrada'])->delete();

        $respuesta = $this->get(route('eventos.create'))->assertOk();

        expect($respuesta->viewData('tipos')->all())->toBe([$this->retiroA->getKey() => 'Retiro'])
            ->and($respuesta->viewData('sedes')->all())->toBe([$this->salonA->getKey() => 'Salón central']);
    });

    it('nace en Borrador y en la organización del usuario, aunque la petición mande otra cosa', function () {
        $this->actingAs($this->organizadorA)
            ->post(route('eventos.store'), eventoValido([
                'id_organizacion' => $this->orgB->id_organizacion, 'id_estado_evento' => EstadoEvento::ABIERTO,
                'logo_path' => '../../.env', 'created_by' => 999,
            ]))
            ->assertSessionHasNoErrors()->assertSessionHas('ok');

        $fila = filaDeEvento();
        expect($fila->id_organizacion)->toBe($this->orgA->id_organizacion)
            ->and($fila->id_estado_evento)->toBe(EstadoEvento::BORRADOR)
            ->and($fila->logo_path)->toBeNull()
            ->and($fila->created_by)->toBe($this->organizadorA->id)
            ->and($fila->fecha_inicio)->toBe('2027-03-10 08:00:00')
            ->and($fila->fecha_fin)->toBe('2027-03-12 17:00:00')
            ->and($fila->cupo)->toBe(120)
            ->and($fila->costo)->toBe('350.50');
    });

    it('admite sin sede, sin límite de cupo y gratuito (RF-M1-06)', function () {
        $this->actingAs($this->adminA)
            ->post(route('eventos.store'), eventoValido(['id_sede' => '', 'cupo' => '', 'costo' => '0', 'descripcion' => '']))
            ->assertSessionHasNoErrors();

        $fila = filaDeEvento();
        expect($fila->id_sede)->toBeNull()->and($fila->cupo)->toBeNull()->and($fila->costo)->toBe('0.00')->and($fila->descripcion)->toBeNull();
    });

    it('acepta los bordes: termina cuando empieza y cupo de una persona', function () {
        $this->actingAs($this->adminA)
            ->post(route('eventos.store'), eventoValido(['fecha_fin' => '2027-03-10T08:00', 'cupo' => '1']))
            ->assertSessionHasNoErrors();
    });

    it('valida fechas, cupo y costo (RF-M1-05)', function (array $cambios, string $campo) {
        $this->actingAs($this->adminA)->post(route('eventos.store'), eventoValido($cambios))->assertSessionHasErrors($campo);

        expect(DB::table('eventos')->count())->toBe(0);
    })->with([
        'sin nombre' => [['nombre_evento' => ''], 'nombre_evento'],
        'nombre largo' => [['nombre_evento' => str_repeat('a', 151)], 'nombre_evento'],
        'termina antes' => [['fecha_fin' => '2027-03-10T07:59'], 'fecha_fin'],
        'sin inicio' => [['fecha_inicio' => ''], 'fecha_inicio'],
        'sin fin' => [['fecha_fin' => ''], 'fecha_fin'],
        'fecha ilegible' => [['fecha_inicio' => 'mañana'], 'fecha_inicio'],
        'día que no existe' => [['fecha_inicio' => '2027-02-30T08:00'], 'fecha_inicio'],
        'cupo cero' => [['cupo' => '0'], 'cupo'],
        'cupo con decimales' => [['cupo' => '2.5'], 'cupo'],
        'cupo enorme' => [['cupo' => '99999999999'], 'cupo'],
        'sin costo' => [['costo' => ''], 'costo'],
        'costo negativo' => [['costo' => '-1'], 'costo'],
        'costo con tres decimales' => [['costo' => '1.005'], 'costo'],
        'costo que no cabe' => [['costo' => '100000000'], 'costo'],
    ]);

    it('rechaza el tipo y la sede de otra organización, borrados o inexistentes (RN-01)', function (string $campo, Closure $valor) {
        $this->actingAs($this->adminA);
        $id = $valor();

        $this->post(route('eventos.store'), eventoValido([$campo => $id]))->assertSessionHasErrors($campo);

        expect(DB::table('eventos')->count())->toBe(0);
    })->with([
        'tipo ajeno' => ['id_tipo_evento', fn () => test()->retiroB->getKey()],
        'sede ajena' => ['id_sede', fn () => test()->salonB->getKey()],
        'tipo borrado' => ['id_tipo_evento', fn () => tap(test()->retiroA)->delete()->getKey()],
        'sede borrada' => ['id_sede', fn () => tap(test()->salonA)->delete()->getKey()],
        'tipo inexistente' => ['id_tipo_evento', fn () => 999999],
    ]);

    it('guarda el logo en el disco público con su ruta', function () {
        $this->actingAs($this->adminA)
            ->post(route('eventos.store'), eventoValido(['logo' => UploadedFile::fake()->image('afiche.png')]))
            ->assertSessionHasNoErrors();

        $ruta = filaDeEvento()->logo_path;
        expect($ruta)->toStartWith(EventoService::CARPETA_LOGOS.'/');
        Storage::disk('public')->assertExists($ruta);
    });

    it('un archivo que no es imagen no se guarda', function () {
        $this->actingAs($this->adminA)
            ->post(route('eventos.store'), eventoValido(['logo' => UploadedFile::fake()->create('virus.svg', 10, 'image/svg+xml')]))
            ->assertSessionHasErrors('logo');

        expect(Storage::disk('public')->allFiles())->toBe([]);
    });

    it('si el evento no se puede guardar, el logo no queda huérfano', function () {
        $this->actingAs($this->adminA);

        // Sin organización de por medio el trait lanza al guardar.
        expect(fn () => app(EventoService::class)->crear(['nombre_evento' => 'X'], UploadedFile::fake()->image('a.png')))->toThrow(Throwable::class);
        expect(Storage::disk('public')->allFiles())->toBe([]);
    });

    it('al volver con errores conserva lo escrito en los campos de fecha', function () {
        $this->actingAs($this->adminA)->from(route('eventos.create'))
            ->post(route('eventos.store'), eventoValido(['nombre_evento' => '']));

        $this->get(route('eventos.create'))->assertSee('value="2027-03-10T08:00"', false)->assertSee('value="2027-03-12T17:00"', false);
    });
});

/** Los nombres que trae la tabla, en su orden. */
function eventosListados(array $parametros = []): array
{
    return test()->get(route('eventos.index', $parametros))->assertOk()->viewData('eventos')->pluck('nombre_evento')->all();
}

describe('listado', function () {
    beforeEach(function () {
        $this->actingAs($this->superadmin);
        $this->capacitacionA = TipoEvento::factory()->deOrganizacion($this->orgA)->create(['nombre_tipo_evento' => 'Capacitación']);
        $de = Evento::factory()->deOrganizacion($this->orgA);
        $this->marzo = $de->create(['nombre_evento' => 'Retiro 100% joven', 'id_tipo_evento' => $this->retiroA->getKey(), 'fecha_inicio' => '2027-03-10 08:00', 'fecha_fin' => '2027-03-12 17:00']);
        $this->abril = $de->enEstado(EstadoEvento::ABIERTO)->create(['nombre_evento' => 'Curso de líderes', 'id_tipo_evento' => $this->capacitacionA->getKey(), 'fecha_inicio' => '2027-04-05 08:00', 'fecha_fin' => '2027-04-05 12:00', 'cupo' => 40, 'costo' => '1250.00']);
        $de->create(['nombre_evento' => 'Convención 0', 'fecha_inicio' => '2027-05-01 08:00', 'fecha_fin' => '2027-05-02 12:00']);
        Evento::factory()->deOrganizacion($this->orgB)->create(['nombre_evento' => 'Retiro de B']);
        $this->actingAs($this->adminA);
    });

    it('muestra los eventos de la organización con su tipo, estado, cupo y costo', function () {
        assertEnLista($this->get(route('eventos.index')), 'Curso de líderes', 'Capacitación', 'Abierto', '40', 'L 1,250.00', 'Gratuito', 'Sin límite', '05/04/2027 08:00')
            ->assertOk()->assertDontSee('Retiro de B')->assertSee('Mostrando 1–3 de 3');
    });

    it('lo ven el Administrador y el Organizador; los demás roles, no', function (string $propiedad, int $estado) {
        $this->actingAs($this->{$propiedad})->get(route('eventos.index'))->assertStatus($estado);
        $this->actingAs($this->{$propiedad})->get(route('eventos.show', $this->marzo))->assertStatus($estado);
    })->with([['adminA', 200], ['organizadorA', 200], ['registroA', 403], ['participanteA', 403]]);

    it('busca por nombre, toma literales los comodines y «0» filtra', function (string $texto, array $esperados) {
        expect(eventosListados(['q' => $texto]))->toBe($esperados);
    })->with([
        'parte del nombre' => ['líderes', ['Curso de líderes']],
        'porcentaje' => ['100%', ['Retiro 100% joven']],
        'guion bajo' => ['_', []],
        'cero' => ['0', ['Convención 0', 'Retiro 100% joven']],
    ]);

    it('ordena por fecha de inicio, del más reciente al más antiguo, y desempata por id', function () {
        // El último creado es el más antiguo, y hay otro que empata con abril: ni el orden de alta ni el id bastan.
        $this->actingAs($this->superadmin);
        $de = Evento::factory()->deOrganizacion($this->orgA);
        $de->create(['nombre_evento' => 'Empate de abril', 'fecha_inicio' => '2027-04-05 08:00', 'fecha_fin' => '2027-04-05 09:00']);
        $de->create(['nombre_evento' => 'Enero', 'fecha_inicio' => '2027-01-10 08:00', 'fecha_fin' => '2027-01-10 09:00']);
        $this->actingAs($this->adminA);

        expect(eventosListados())->toBe(['Convención 0', 'Empate de abril', 'Curso de líderes', 'Retiro 100% joven', 'Enero']);
    });

    it('filtra por estado y por tipo', function () {
        expect(eventosListados(['estado' => EstadoEvento::ABIERTO]))->toBe(['Curso de líderes'])
            ->and(eventosListados(['estado' => EstadoEvento::BORRADOR]))->toBe(['Convención 0', 'Retiro 100% joven'])
            ->and(eventosListados(['tipo' => $this->capacitacionA->getKey()]))->toBe(['Curso de líderes'])
            ->and(eventosListados(['tipo' => $this->retiroB->getKey()]))->toBe([]);
    });

    it('el rango de fechas trae lo que ocurre dentro de él, con los dos extremos incluidos', function (array $rango, array $esperados) {
        expect(eventosListados($rango))->toBe($esperados);
    })->with([
        'empieza el último día' => [['desde' => '2027-04-01', 'hasta' => '2027-04-05'], ['Curso de líderes']],
        'termina el primer día' => [['desde' => '2027-03-12', 'hasta' => '2027-03-30'], ['Retiro 100% joven']],
        'está en curso' => [['desde' => '2027-03-11', 'hasta' => '2027-03-11'], ['Retiro 100% joven']],
        'solo desde' => [['desde' => '2027-04-06'], ['Convención 0']],
        'solo hasta' => [['hasta' => '2027-03-09'], []],
    ]);

    it('rechaza parámetros inválidos, y con 422 si es el listado dinámico', function (array $parametros) {
        $this->get(route('eventos.index', $parametros))->assertSessionHasErrors();
        $this->get(route('eventos.index', $parametros), ['X-Requested-With' => 'XMLHttpRequest'])->assertStatus(422);
    })->with([
        'estado' => [['estado' => 9]],
        'rango al revés' => [['desde' => '2027-05-01', 'hasta' => '2027-04-01']],
        'por página' => [['per_page' => 1000]],
    ]);

    it('pagina, ordena del más reciente al más antiguo y conserva los filtros', function () {
        Evento::factory()->deOrganizacion($this->orgA)->count(12)->create(['nombre_evento' => 'Serie']);
        DB::enableQueryLog();

        $respuesta = $this->get(route('eventos.index', ['per_page' => 10, 'q' => 'Serie']));

        expect($respuesta->viewData('eventos')->total())->toBe(12)
            ->and($respuesta->viewData('eventos')->url(2))->toContain('q=Serie')
            ->and(collect(DB::getQueryLog())->pluck('query')->first(fn ($sql) => str_contains($sql, 'from `eventos`') && str_contains($sql, 'limit')))->toContain('order by `fecha_inicio` desc, `id_evento` desc');
    });

    it('no consulta el tipo ni el estado evento por evento', function () {
        DB::enableQueryLog();
        $this->get(route('eventos.index'))->assertOk();
        $consultas = collect(DB::getQueryLog())->pluck('query')->filter(fn ($sql) => str_contains($sql, 'from `catalogo_tipos_evento`') || str_contains($sql, 'from `catalogo_estados_evento`'));

        // Una por la relación de la tabla y una por el filtro, de cada catálogo.
        expect($consultas->count())->toBe(4);
    });

    it('la petición AJAX recibe solo la tabla', function () {
        $this->get(route('eventos.index'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('Curso de líderes')->assertDontSee('data-list-form', false)->assertDontSee('<html', false);
    });

    it('sin eventos invita a crear el primero, y sin coincidencias ofrece limpiar', function () {
        assertEnLista($this->get(route('eventos.index', ['q' => 'zzz'])), 'Ningún evento coincide con la búsqueda', 'Limpiar filtros');

        $sinEventos = User::factory()->deOrganizacion($this->orgB)->conRol(Rol::AdministradorOrganizacion)->create();
        $this->actingAs($sinEventos);
        Inquilino::como($this->orgB, fn () => Evento::query()->get()->each->delete());

        assertEnLista($this->get(route('eventos.index')), 'Todavía no hay eventos', route('eventos.create'));
    });

    it('el detalle muestra los datos y enlaza la sede', function () {
        $sede = Inquilino::como($this->orgA, function () {
            $this->marzo->update(['id_sede' => $this->salonA->getKey(), 'descripcion' => 'Tres días fuera']);

            return $this->salonA;
        });

        $this->get(route('eventos.show', $this->marzo))
            ->assertOk()->assertSee('Retiro 100% joven')->assertSee('Tres días fuera')->assertSee('12/03/2027 17:00')
            ->assertSee(route('sedes.show', $sede), false);
    });

    it('el detalle de un evento de otra organización es 404', function () {
        $ajeno = Inquilino::como($this->orgB, fn () => Evento::firstOrFail());

        $this->get(route('eventos.show', $ajeno->getKey()))->assertNotFound();
    });

    it('el menú ofrece Eventos a quien los gestiona', function () {
        $this->get(route('eventos.index'))->assertSee('data-tip="Eventos"', false);
    });
});

describe('editar', function () {
    beforeEach(function () {
        $this->actingAs($this->superadmin);
        $this->evento = Evento::factory()->deOrganizacion($this->orgA)->create(['nombre_evento' => 'Original', 'id_tipo_evento' => $this->retiroA->getKey(), 'cupo' => 50]);
        $this->actingAs($this->organizadorA);
    });

    it('guarda los cambios y quién los hizo, sin mover el evento de organización ni de estado', function () {
        $this->put(route('eventos.update', $this->evento), eventoValido(['id_organizacion' => $this->orgB->id_organizacion, 'id_estado_evento' => 4]))
            ->assertRedirect(route('eventos.show', $this->evento))->assertSessionHas('ok');

        $fila = filaDeEvento();
        expect($fila->id_organizacion)->toBe($this->orgA->id_organizacion)
            ->and($fila->id_estado_evento)->toBe(EstadoEvento::BORRADOR)
            ->and($fila->updated_by)->toBe($this->organizadorA->id)
            ->and($fila->costo)->toBe('350.50');
    });

    it('el formulario llega con lo guardado', function () {
        $this->get(route('eventos.edit', $this->evento))->assertOk()
            ->assertSee('value="Original"', false)->assertSee('value="50"', false)
            ->assertSee('value="'.$this->evento->fecha_inicio->format('Y-m-d\TH:i').'"', false);
    });

    it('vaciar el cupo y la sede los deja sin definir', function () {
        $this->put(route('eventos.update', $this->evento), eventoValido(['cupo' => '', 'id_sede' => '']))->assertSessionHasNoErrors();

        expect(filaDeEvento()->cupo)->toBeNull()->and(filaDeEvento()->id_sede)->toBeNull();
    });

    it('valida igual que al crear, también la organización del tipo', function () {
        $this->put(route('eventos.update', $this->evento), eventoValido(['id_tipo_evento' => $this->retiroB->getKey(), 'fecha_fin' => '2027-03-01T08:00']))
            ->assertSessionHasErrors(['id_tipo_evento', 'fecha_fin']);

        expect(filaDeEvento('Original'))->not->toBeNull();
    });

    it('los roles sin permiso no editan, y el de otra organización da 404', function () {
        $this->actingAs($this->registroA)->get(route('eventos.edit', $this->evento))->assertForbidden();
        $this->actingAs($this->registroA)->put(route('eventos.update', $this->evento), eventoValido())->assertForbidden();

        $deB = User::factory()->deOrganizacion($this->orgB)->conRol(Rol::AdministradorOrganizacion)->create();
        $this->actingAs($deB)->put(route('eventos.update', $this->evento), eventoValido())->assertNotFound();

        expect(filaDeEvento('Original'))->not->toBeNull();
    });

    it('cambia el logo, borra el anterior y permite quitarlo', function () {
        $this->put(route('eventos.update', $this->evento), eventoValido(['logo' => UploadedFile::fake()->image('uno.png')]));
        $primero = filaDeEvento()->logo_path;

        $this->put(route('eventos.update', $this->evento), eventoValido(['logo' => UploadedFile::fake()->image('dos.png')]));
        $segundo = filaDeEvento()->logo_path;

        Storage::disk('public')->assertMissing($primero);
        Storage::disk('public')->assertExists($segundo);

        $this->put(route('eventos.update', $this->evento), eventoValido());
        expect(filaDeEvento()->logo_path)->toBe($segundo);

        $this->put(route('eventos.update', $this->evento), eventoValido(['quitar_logo' => '1']));
        expect(filaDeEvento()->logo_path)->toBeNull();
        Storage::disk('public')->assertMissing($segundo);
    });

    it('un evento Finalizado o Cancelado no se edita, ni siquiera por el Superadministrador (RN-35)', function (int $estado, string $nombre) {
        $this->actingAs($this->superadmin);
        $cerrado = Evento::factory()->deOrganizacion($this->orgA)->enEstado($estado)->create(['nombre_evento' => 'Terminado']);

        foreach ([$this->organizadorA, $this->superadmin] as $actor) {
            $this->actingAs($actor)->withSession([Inquilino::SESION => $this->orgA->id_organizacion]);

            $this->from(route('eventos.index'))->get(route('eventos.edit', $cerrado))
                ->assertRedirect(route('eventos.index'))->assertSessionHas('error', "No se puede editar un evento {$nombre}.");
            $this->from(route('eventos.index'))->put(route('eventos.update', $cerrado), eventoValido())->assertSessionHas('error');
        }

        expect(filaDeEvento('Terminado'))->not->toBeNull()->and(filaDeEvento())->toBeNull();
    })->with([[EstadoEvento::FINALIZADO, 'Finalizado'], [EstadoEvento::CANCELADO, 'Cancelado']]);

    it('la tabla y el detalle no ofrecen editar lo que es de solo lectura', function () {
        $this->actingAs($this->superadmin);
        $cerrado = Evento::factory()->deOrganizacion($this->orgA)->enEstado(EstadoEvento::FINALIZADO)->create();
        $this->actingAs($this->organizadorA);

        assertEnLista($this->get(route('eventos.index')), route('eventos.edit', $this->evento))->assertDontSee(route('eventos.edit', $cerrado), false);
        $this->get(route('eventos.show', $cerrado))->assertOk()->assertDontSee(route('eventos.edit', $cerrado), false);
    });
});

describe('estados (RF-M1-08)', function () {
    function eventoEn(int $estado): Evento
    {
        test()->actingAs(test()->superadmin);
        $evento = Evento::factory()->deOrganizacion(test()->orgA)->enEstado($estado)->create(['nombre_evento' => 'Retiro anual']);

        // Los destinos tienen que existir en el catálogo: la suite no lo siembra.
        foreach ([1 => 'Borrador', 2 => 'Abierto', 3 => 'Cerrado', 4 => 'Finalizado', 5 => 'Cancelado'] as $id => $nombre) {
            if (! EstadoEvento::whereKey($id)->exists()) {
                (new EstadoEvento)->forceFill(['id_estado_evento' => $id, 'nombre_estado_evento' => $nombre])->save();
            }
        }

        test()->actingAs(test()->organizadorA);

        return $evento;
    }

    it('permite exactamente las transiciones del ciclo', function (int $desde, int $hacia, bool $permitida) {
        $evento = eventoEn($desde);

        $respuesta = $this->from(route('eventos.show', $evento))->patch(route('eventos.estado.update', $evento), ['estado' => $hacia]);

        expect(filaDeEvento()->id_estado_evento)->toBe($permitida ? $hacia : $desde);
        $respuesta->assertSessionHas($permitida ? 'ok' : 'error');
    })->with(function () {
        $permitidas = [[1, 2], [1, 5], [2, 3], [2, 5], [3, 4], [3, 5]];

        foreach (range(1, 5) as $desde) {
            foreach (range(2, 5) as $hacia) {
                yield "$desde a $hacia" => [$desde, $hacia, in_array([$desde, $hacia], $permitidas, true)];
            }
        }
    });

    it('guarda quién lo cambió y lo dice', function () {
        $evento = eventoEn(EstadoEvento::BORRADOR);

        $this->patch(route('eventos.estado.update', $evento), ['estado' => EstadoEvento::ABIERTO])
            ->assertRedirect(route('eventos.show', $evento))->assertSessionHas('ok', 'El evento «Retiro anual» pasó a Abierto.');

        expect(filaDeEvento()->updated_by)->toBe($this->organizadorA->id);
    });

    it('no acepta Borrador ni un estado que no existe', function (mixed $estado) {
        $evento = eventoEn(EstadoEvento::ABIERTO);

        $this->patch(route('eventos.estado.update', $evento), ['estado' => $estado])->assertSessionHasErrors('estado');

        expect(filaDeEvento()->id_estado_evento)->toBe(EstadoEvento::ABIERTO);
    })->with(['borrador' => [1], 'inexistente' => [9], 'vacío' => ['']]);

    it('el detalle ofrece solo los pasos posibles desde su estado', function (int $desde, array $acciones) {
        $evento = eventoEn($desde);
        $respuesta = $this->get(route('eventos.show', $evento))->assertOk();

        foreach ([2, 3, 4, 5] as $destino) {
            $enlace = 'href="'.e(route('eventos.estado', ['evento' => $evento, 'estado' => $destino])).'"';
            in_array($destino, $acciones, true) ? $respuesta->assertSee($enlace, false) : $respuesta->assertDontSee($enlace, false);
        }
    })->with([[1, [2, 5]], [2, [3, 5]], [3, [4, 5]], [4, []], [5, []]]);

    it('la confirmación explica la consecuencia y no cambia nada por sí sola', function () {
        $evento = eventoEn(EstadoEvento::BORRADOR);

        $this->get(route('eventos.estado', ['evento' => $evento, 'estado' => EstadoEvento::CANCELADO]))
            ->assertOk()->assertSee('¿Cancelar evento «Retiro anual»?')->assertSee('No se puede deshacer.')->assertSee('name="estado" value="5"', false);

        expect(filaDeEvento()->id_estado_evento)->toBe(EstadoEvento::BORRADOR);
    });

    it('la confirmación de un paso que no se puede dar vuelve con el aviso', function () {
        $evento = eventoEn(EstadoEvento::BORRADOR);

        $this->from(route('eventos.show', $evento))->get(route('eventos.estado', ['evento' => $evento, 'estado' => EstadoEvento::FINALIZADO]))
            ->assertRedirect(route('eventos.show', $evento))->assertSessionHas('error', 'Un evento Borrador no puede pasar a Finalizado.');
    });

    it('los roles sin permiso no lo cambian, y desde otra organización es 404', function () {
        $evento = eventoEn(EstadoEvento::BORRADOR);
        $parametros = ['evento' => $evento, 'estado' => EstadoEvento::ABIERTO];

        $this->actingAs($this->registroA)->get(route('eventos.estado', $parametros))->assertForbidden();
        $this->actingAs($this->registroA)->patch(route('eventos.estado.update', $evento), ['estado' => 2])->assertForbidden();

        $deB = User::factory()->deOrganizacion($this->orgB)->conRol(Rol::AdministradorOrganizacion)->create();
        $this->actingAs($deB)->patch(route('eventos.estado.update', $evento), ['estado' => 2])->assertNotFound();

        expect(filaDeEvento()->id_estado_evento)->toBe(EstadoEvento::BORRADOR);
    });

    it('en el diálogo, confirmar devuelve el fragmento y el cambio responde 204', function () {
        $evento = eventoEn(EstadoEvento::BORRADOR);
        $ruta = '/eventos/'.$evento->getKey().'/estado?estado=2';
        $cabeceras = ['X-Dialogo' => $ruta];

        $this->withHeaders($cabeceras)->get($ruta)->assertOk()->assertSee('data-dialogo-contenido', false)->assertDontSee('<html', false);
        $this->withHeaders($cabeceras)->patch(route('eventos.estado.update', $evento), ['estado' => 2])->assertNoContent();
    });
});

describe('eliminar y papelera', function () {
    beforeEach(function () {
        $this->actingAs($this->superadmin);
        $de = Evento::factory()->deOrganizacion($this->orgA);
        $this->evento = $de->create(['nombre_evento' => 'Retiro anual', 'id_tipo_evento' => $this->retiroA->getKey(), 'id_sede' => $this->salonA->getKey()]);
        $this->otro = $de->create(['nombre_evento' => 'Sigue activo']);
        $this->actingAs($this->adminA);
    });

    function eliminarEvento(Evento $evento): void
    {
        test()->delete(route('eventos.destroy', $evento))->assertRedirect(route('eventos.index'));
    }

    it('eliminar es suave y queda atribuido; el Organizador también puede', function () {
        $this->actingAs($this->organizadorA)->delete(route('eventos.destroy', $this->evento))->assertSessionHas('ok');

        expect(filaDeEvento()->deleted_at)->not->toBeNull()->and(filaDeEvento()->deleted_by)->toBe($this->organizadorA->id);
        expect(eventosListados())->toBe(['Sigue activo']);
    });

    it('un evento de solo lectura también se puede eliminar', function () {
        $this->actingAs($this->superadmin);
        $cerrado = Evento::factory()->deOrganizacion($this->orgA)->enEstado(EstadoEvento::FINALIZADO)->create();
        $this->actingAs($this->adminA);

        $this->get(route('eventos.show', $cerrado))->assertSee(route('eventos.eliminar', $cerrado), false);
        eliminarEvento($cerrado);
        expect(DB::table('eventos')->where('id_evento', $cerrado->getKey())->value('deleted_at'))->not->toBeNull();
    });

    it('la confirmación no borra nada', function () {
        $this->get(route('eventos.eliminar', $this->evento))->assertOk()->assertSee('¿Eliminar «Retiro anual»?');

        expect(filaDeEvento()->deleted_at)->toBeNull();
    });

    it('la papelera lista solo lo borrado de la organización, con su filtro y su orden', function () {
        eliminarEvento($this->evento);
        // Creado mucho antes de borrarlo: así el rango de la papelera no puede acertar por la fecha de creación.
        DB::table('eventos')->where('id_evento', $this->evento->getKey())->update(['created_at' => '2020-01-01 00:00:00']);
        DB::enableQueryLog();

        assertEnLista($this->get(route('eventos.papelera')), 'Retiro anual', 'Retiro', route('eventos.restaurar', $this->evento))
            ->assertOk()->assertDontSee('Sigue activo')->assertSee('Mostrando 1–1 de 1');

        expect(collect(DB::getQueryLog())->pluck('query')->first(fn ($sql) => str_contains($sql, 'from `eventos`') && str_contains($sql, 'limit')))->toContain('order by `fecha_inicio` desc, `id_evento` desc');

        $hoy = now()->format('Y-m-d');
        foreach ([['q' => 'retiro'], ['desde' => $hoy, 'hasta' => $hoy], ['tipo' => $this->retiroA->getKey()]] as $filtro) {
            expect($this->get(route('eventos.papelera', $filtro))->viewData('eventos')->pluck('nombre_evento')->all())->toBe(['Retiro anual']);
        }
        foreach ([['q' => 'zzz'], ['desde' => now()->addDay()->format('Y-m-d')], ['hasta' => now()->subDay()->format('Y-m-d')]] as $filtro) {
            expect($this->get(route('eventos.papelera', $filtro))->viewData('eventos')->total())->toBe(0);
        }
    });

    it('la papelera y restaurar son solo del Administrador', function () {
        eliminarEvento($this->evento);

        $this->actingAs($this->organizadorA)->get(route('eventos.papelera'))->assertForbidden();
        $this->actingAs($this->organizadorA)->post(route('eventos.restaurar', $this->evento))->assertForbidden();
        $this->actingAs($this->organizadorA)->get(route('eventos.index'))->assertDontSee(route('eventos.papelera'), false);
        $this->actingAs($this->registroA)->delete(route('eventos.destroy', $this->otro))->assertForbidden();
        $this->actingAs($this->registroA)->get(route('eventos.eliminar', $this->otro))->assertForbidden();
    });

    it('restaurar lo devuelve al listado; repetirlo avisa', function () {
        eliminarEvento($this->evento);

        $this->post(route('eventos.restaurar', $this->evento))->assertSessionHas('ok');
        expect(filaDeEvento()->deleted_at)->toBeNull()->and(filaDeEvento()->deleted_by)->toBeNull();

        $this->post(route('eventos.restaurar', $this->evento))->assertSessionHas('aviso');
    });

    it('lo de otra organización es 404 al eliminar y al restaurar', function () {
        $deB = User::factory()->deOrganizacion($this->orgB)->conRol(Rol::AdministradorOrganizacion)->create();
        $this->actingAs($deB)->delete(route('eventos.destroy', $this->evento))->assertNotFound();
        expect(filaDeEvento()->deleted_at)->toBeNull();

        $this->actingAs($this->adminA);
        eliminarEvento($this->evento);
        $this->actingAs($deB)->post(route('eventos.restaurar', $this->evento))->assertNotFound();
        expect(filaDeEvento()->deleted_at)->not->toBeNull();
    });

    it('no se elimina la sede ni el tipo que un evento usa (RN-36)', function (string $ruta, string $cual, string $tabla, string $mensaje) {
        $registro = $this->{$cual};

        $this->from(route('eventos.index'))->delete(route($ruta, $registro))->assertSessionHas('error', $mensaje);
        expect(DB::table($tabla)->where($registro->getKeyName(), $registro->getKey())->value('deleted_at'))->toBeNull();

        eliminarEvento($this->evento);
        $this->delete(route($ruta, $registro))->assertSessionHas('ok');
    })->with([
        ['sedes.destroy', 'salonA', 'sedes', 'No se puede eliminar: la usan 1 evento(s) sin terminar. Cambiales la sede o mandalos a la papelera primero.'],
        ['tipos-evento.destroy', 'retiroA', 'catalogo_tipos_evento', 'No se puede eliminar: lo usan 1 evento(s) sin terminar. Cambiales el tipo o mandalos a la papelera primero.'],
    ]);

    it('no se restaura un evento cuya sede o cuyo tipo están en la papelera (RN-36)', function (string $ruta, string $cual, string $mensaje) {
        eliminarEvento($this->evento);
        $this->delete(route($ruta, $this->{$cual}))->assertSessionHas('ok');

        $this->from(route('eventos.papelera'))->post(route('eventos.restaurar', $this->evento))->assertSessionHas('error', $mensaje);

        expect(filaDeEvento()->deleted_at)->not->toBeNull();
    })->with([
        ['sedes.destroy', 'salonA', 'No se puede restaurar: su sede «Salón central» está en la papelera. Restaurala primero.'],
        ['tipos-evento.destroy', 'retiroA', 'No se puede restaurar: su tipo «Retiro» está en la papelera. Restauralo primero.'],
    ]);
});

describe('límite de eventos del plan (RN-08)', function () {
    beforeEach(function () {
        $this->actingAs($this->superadmin);
        $this->orgA->plan->update(['max_eventos' => 2, 'nombre_plan' => 'Básico']);
        $this->primero = Evento::factory()->deOrganizacion($this->orgA)->create(['nombre_evento' => 'Uno']);
        Evento::factory()->deOrganizacion($this->orgB)->count(3)->create();
        $this->actingAs($this->adminA);
    });

    function segundoEvento(int $estado = EstadoEvento::BORRADOR): Evento
    {
        test()->actingAs(test()->superadmin);
        $evento = Evento::factory()->deOrganizacion(test()->orgA)->enEstado($estado)->create(['nombre_evento' => 'Dos']);
        test()->actingAs(test()->adminA);

        return $evento;
    }

    it('deja crear hasta el límite, sin contar los de otra organización', function () {
        $this->post(route('eventos.store'), eventoValido())->assertSessionHasNoErrors();

        expect(filaDeEvento())->not->toBeNull();
    });

    it('rechaza el que se pasa, dice por qué, conserva lo escrito y no guarda el logo', function (int $estado) {
        segundoEvento($estado);

        $this->from(route('eventos.create'))
            ->post(route('eventos.store'), eventoValido(['logo' => UploadedFile::fake()->image('a.png')]))
            ->assertSessionHasErrors('plan');

        expect(filaDeEvento())->toBeNull()->and(Storage::disk('public')->allFiles())->toBe([]);
        $this->get(route('eventos.create'))
            ->assertSee('Tu plan «Básico» permite hasta 2 evento(s)')->assertSee('value="Retiro anual"', false);
    })->with(['en Borrador' => [EstadoEvento::BORRADOR], 'un Cancelado también cuenta' => [EstadoEvento::CANCELADO]]);

    it('el formulario avisa antes de llenarlo, y sin límite no avisa', function () {
        $this->get(route('eventos.create'))->assertOk()->assertDontSee('permite hasta');

        segundoEvento();
        $this->get(route('eventos.create'))->assertOk()->assertSee('permite hasta 2 evento(s)');

        $this->actingAs($this->superadmin);
        $this->orgA->plan->update(['max_eventos' => null]);
        $this->actingAs($this->adminA);
        $this->get(route('eventos.create'))->assertDontSee('permite hasta');
        $this->post(route('eventos.store'), eventoValido())->assertSessionHasNoErrors();
    });

    it('lo de la papelera no cuenta, y no se restaura lo que no cabe', function () {
        $segundo = segundoEvento();
        $this->delete(route('eventos.destroy', $segundo));
        $this->post(route('eventos.store'), eventoValido())->assertSessionHasNoErrors();

        $this->from(route('eventos.papelera'))->post(route('eventos.restaurar', $segundo))->assertSessionHas('error');
        expect(filaDeEvento('Dos')->deleted_at)->not->toBeNull();

        $this->delete(route('eventos.destroy', $this->primero));
        $this->post(route('eventos.restaurar', $segundo))->assertSessionHas('ok');
    });

    it('en el diálogo el rechazo vuelve como 422 con el aviso', function () {
        segundoEvento();
        $ruta = '/eventos/create';

        $this->withHeaders(['X-Dialogo' => $ruta])->post(route('eventos.store'), eventoValido())
            ->assertStatus(422)->assertSee('permite hasta 2 evento(s)')->assertSee('data-dialogo-contenido', false);
    });
});

describe('sede y tipo de un evento terminado (RN-36)', function () {
    function eventoQueUsa(int $estado): Evento
    {
        test()->actingAs(test()->superadmin);
        $evento = Evento::factory()->deOrganizacion(test()->orgA)->enEstado($estado)
            ->create(['nombre_evento' => 'Retiro anual', 'id_tipo_evento' => test()->retiroA->getKey(), 'id_sede' => test()->salonA->getKey()]);
        test()->actingAs(test()->adminA);

        return $evento;
    }

    it('un evento sin terminar retiene su sede y su tipo', function (int $estado) {
        eventoQueUsa($estado);

        $this->delete(route('sedes.destroy', $this->salonA))->assertSessionHas('error');
        $this->delete(route('tipos-evento.destroy', $this->retiroA))->assertSessionHas('error');
    })->with([[EstadoEvento::BORRADOR], [EstadoEvento::ABIERTO], [EstadoEvento::CERRADO]]);

    it('uno terminado no, y los sigue nombrando marcados como eliminados, también tras restaurarlo', function (int $estado) {
        $evento = eventoQueUsa($estado);

        $this->delete(route('sedes.destroy', $this->salonA))->assertSessionHas('ok');
        $this->delete(route('tipos-evento.destroy', $this->retiroA))->assertSessionHas('ok');

        assertEnLista($this->get(route('eventos.index')), 'Retiro (eliminado)')->assertOk();
        $this->get(route('eventos.show', $evento))->assertOk()
            ->assertSee('Salón central (eliminada)')->assertSee('Retiro (eliminado)')
            ->assertDontSee(route('sedes.show', $this->salonA), false);

        $this->delete(route('eventos.destroy', $evento));
        assertEnLista($this->get(route('eventos.papelera')), 'Retiro (eliminado)');
        $this->post(route('eventos.restaurar', $evento))->assertSessionHas('ok');
        expect(filaDeEvento()->deleted_at)->toBeNull();
    })->with([[EstadoEvento::FINALIZADO], [EstadoEvento::CANCELADO]]);
});

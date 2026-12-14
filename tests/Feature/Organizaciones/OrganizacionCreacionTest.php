<?php

use App\Models\Organizacion;
use App\Models\Plan;
use App\Models\PlanTarifa;
use App\Models\User;
use App\Services\OrganizacionService;
use Database\Seeders\RolesSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Creación de organizaciones. La denegación a un usuario de organización se prueba en
 * Base/AutorizacionPlataformaTest.
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class); // el primer administrador (RN-29) necesita su rol
    Storage::fake('public');
    $this->superadmin = User::factory()->superadministrador()->create();
    $this->actingAs($this->superadmin);
    $this->tarifa = PlanTarifa::factory()->modalidad(2)->create();
});

function datosDeOrganizacion(PlanTarifa $tarifa, array $cambios = []): array
{
    return array_merge([
        'nombre_organizacion' => 'Iglesia Central',
        'slug' => 'iglesia-central',
        'correo_contacto' => 'contacto@iglesia.test',
        'telefono' => '2222-3333',
        'id_plan' => $tarifa->id_plan,
        'id_modalidad' => $tarifa->id_modalidad,
        'activa' => '1',
        'fecha_vencimiento' => '2027-06-30',
    ] + datosDelAdministrador(), $cambios);
}

/**
 * Un archivo subido de verdad: con el contenido en disco y el tipo que el cliente
 * declara (que puede mentir). UploadedFile::fake() deduce el tipo del nombre, así
 * que no sirve para probar que la validación mira el contenido.
 */
function archivoSubido(string $nombre, string $contenido, string $tipoDeclarado = 'image/png'): UploadedFile
{
    $ruta = tempnam(sys_get_temp_dir(), 'logo');
    file_put_contents($ruta, $contenido);

    return new UploadedFile($ruta, $nombre, $tipoDeclarado, null, true);
}

describe('el formulario', function () {
    test('se muestra al Superadministrador con los planes y las modalidades', function () {
        $this->get(route('organizaciones.create'))
            ->assertOk()
            ->assertSee('Nueva organización')
            ->assertSee('name="slug"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="logo"', false)
            ->assertSee('Mensual')
            ->assertSee('Si hay errores, volvé a seleccionar el archivo.')
            ->assertSee('Es la dirección pública');
    });

    test('nace con la organización marcada como activa', function () {
        $this->get(route('organizaciones.create'))->assertSeeInOrder(['id="activa"', 'checked'], false);
    });

    test('un visitante no puede ver ni enviar el formulario', function () {
        auth()->logout();

        $this->get(route('organizaciones.create'))->assertRedirect(route('login'));
        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa))->assertRedirect(route('login'));
        expect(Organizacion::count())->toBe(0);
    });
});

describe('crear', function () {
    test('una organización válida se crea, se atribuye al actor y se avisa', function () {
        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa))
            ->assertOk()
            ->assertSee('Organización creada');

        $organizacion = Organizacion::firstOrFail();
        expect($organizacion->nombre_organizacion)->toBe('Iglesia Central')
            ->and($organizacion->slug)->toBe('iglesia-central')
            ->and($organizacion->id_plan)->toBe($this->tarifa->id_plan)
            ->and($organizacion->id_modalidad)->toBe(2)
            ->and($organizacion->activa)->toBeTrue()
            ->and($organizacion->fecha_vencimiento->toDateString())->toBe('2027-06-30')
            ->and($organizacion->logo_path)->toBeNull()
            ->and($organizacion->created_by)->toBe($this->superadmin->id);
    });

    test('solo el nombre, el slug, el plan, la modalidad y el primer administrador son obligatorios', function () {
        $this->post(route('organizaciones.store'), [
            'nombre_organizacion' => 'Mínima', 'slug' => 'minima',
            'id_plan' => $this->tarifa->id_plan, 'id_modalidad' => 2,
        ] + datosDelAdministrador())->assertSessionHasNoErrors();

        $organizacion = Organizacion::firstOrFail();
        expect($organizacion->correo_contacto)->toBeNull()
            ->and($organizacion->telefono)->toBeNull()
            ->and($organizacion->fecha_vencimiento)->toBeNull()
            ->and($organizacion->activa)->toBeFalse(); // casilla sin marcar = inactiva
    });

    test('los datos obligatorios faltantes se reportan campo por campo, en español', function () {
        $this->post(route('organizaciones.store'), [])
            ->assertSessionHasErrors(['nombre_organizacion', 'slug', 'id_plan'])
            ->assertSessionDoesntHaveErrors('id_modalidad'); // un solo error para el par, no dos

        expect(session('errors')->first('nombre_organizacion'))->toBe('El campo nombre de la organización es obligatorio.')
            ->and(session('errors')->first('id_plan'))->toBe('Elegí el plan y su modalidad de cobro.')
            ->and(Organizacion::count())->toBe(0);
    });

    test('el slug se pasa a minúsculas y se recortan los espacios', function () {
        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa, ['slug' => '  Mi-Iglesia  ']))
            ->assertSessionHasNoErrors();

        expect(Organizacion::firstOrFail()->slug)->toBe('mi-iglesia');
    });

    test('el slug rechaza lo que no sirva en una URL', function (string $slug) {
        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa, ['slug' => $slug]))
            ->assertSessionHasErrors('slug');

        expect(Organizacion::count())->toBe(0);
    })->with(['espacios' => 'mi iglesia', 'tilde' => 'iglesia-ñandú', 'barra' => 'a/b', 'guion al inicio' => '-abc', 'guion al final' => 'abc-', 'guiones dobles' => 'a--b', 'punto' => 'a.b', 'solo símbolos' => '!!!']);

    test('el slug no puede pasar de 80 caracteres', function () {
        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa, ['slug' => str_repeat('a', 81)]))
            ->assertSessionHasErrors('slug');
        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa, ['slug' => str_repeat('a', 80)]))
            ->assertSessionHasNoErrors();
    });

    test('el correo y los largos máximos se validan', function () {
        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa, [
            'correo_contacto' => 'no-es-un-correo', 'telefono' => str_repeat('1', 21), 'nombre_organizacion' => str_repeat('n', 151),
        ]))->assertSessionHasErrors(['correo_contacto', 'telefono', 'nombre_organizacion']);
    });

    test('la fecha de vencimiento tiene que ser una fecha', function () {
        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa, ['fecha_vencimiento' => 'mañana']))
            ->assertSessionHasErrors('fecha_vencimiento');
    });

    test('el actor no se toma de la petición', function () {
        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa, ['created_by' => 999, 'updated_by' => 999, 'logo_path' => 'logos/robado.png']));

        $organizacion = Organizacion::firstOrFail();
        expect($organizacion->created_by)->toBe($this->superadmin->id)
            ->and($organizacion->updated_by)->toBeNull()
            ->and($organizacion->logo_path)->toBeNull();
    });
});

describe('el slug es único y también cuenta la papelera', function () {
    test('un slug que ya usa otra organización se rechaza en el campo', function () {
        Organizacion::factory()->deTarifa($this->tarifa)->create(['slug' => 'iglesia-central']);

        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa))
            ->assertSessionHasErrors(['slug' => 'Ese slug ya lo usa otra organización.']);

        expect(Organizacion::count())->toBe(1);
    });

    test('la comparación no distingue mayúsculas', function () {
        Organizacion::factory()->deTarifa($this->tarifa)->create(['slug' => 'iglesia-central']);

        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa, ['slug' => 'IGLESIA-Central']))
            ->assertSessionHasErrors('slug');
    });

    test('el slug de una organización borrada no se libera, y el mensaje explica por qué', function () {
        Organizacion::factory()->deTarifa($this->tarifa)->create(['slug' => 'iglesia-central'])->delete();

        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa))->assertSessionHasErrors('slug');

        $mensaje = session('errors')->first('slug');
        expect($mensaje)->toContain('papelera')
            ->toContain('URL pública')
            ->toContain('llevarían a otra organización')
            ->toContain('restaurá')
            ->and(Organizacion::withTrashed()->count())->toBe(1);
    });
});

describe('el plan y la modalidad', function () {
    test('una modalidad en la que el plan no tiene tarifa se rechaza (RF-M0-04)', function () {
        PlanTarifa::factory()->modalidad(3)->make(); // existe la modalidad Anual, pero no para este plan

        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa, ['id_modalidad' => 3]))
            ->assertSessionHasErrors('id_modalidad');

        expect(session('errors')->first('id_modalidad'))->toContain('no tiene una tarifa en esa modalidad')->toContain($this->tarifa->plan->nombre_plan)
            ->and(Organizacion::count())->toBe(0);
    });

    test('la pareja tiene que ser del mismo plan: la modalidad de otro plan no vale', function () {
        $otro = PlanTarifa::factory()->modalidad(3)->create(); // otro plan con Anual

        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa, ['id_modalidad' => $otro->id_modalidad]))
            ->assertSessionHasErrors('id_modalidad');
    });

    test('una tarifa en la papelera no sirve, y el mensaje dice que hay que restaurarla', function () {
        $this->tarifa->delete();

        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa))->assertSessionHasErrors('id_modalidad');

        expect(session('errors')->first('id_modalidad'))->toContain('papelera')->toContain('restauralá');
    });

    test('un plan inexistente o borrado se rechaza', function () {
        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa, ['id_plan' => 9999]))->assertSessionHasErrors('id_plan');

        $this->tarifa->plan->delete();
        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa))->assertSessionHasErrors('id_plan');
        expect(Organizacion::count())->toBe(0);
    });

    test('una modalidad inexistente se rechaza', function () {
        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa, ['id_modalidad' => 9999]))->assertSessionHasErrors('id_modalidad');
    });

    test('un plan con tarifa en la modalidad se acepta aunque tenga más tarifas', function () {
        $anual = PlanTarifa::factory()->modalidad(3)->create(['id_plan' => $this->tarifa->id_plan]);

        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa, ['id_modalidad' => $anual->id_modalidad]))
            ->assertSessionHasNoErrors();

        expect(Organizacion::firstOrFail()->id_modalidad)->toBe(3);
    });
});

describe('el logo (RNF-10)', function () {
    test('se guarda en el disco public con un nombre generado, nunca el original', function () {
        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa) + ['logo' => UploadedFile::fake()->image('mi logo (final).png', 100, 100)])
            ->assertSessionHasNoErrors();

        $ruta = Organizacion::firstOrFail()->logo_path;

        expect($ruta)->toStartWith('logos/')
            ->not->toContain('mi logo')
            ->not->toContain('final')
            ->and(basename($ruta))->toMatch('/^[A-Za-z0-9]{40}\.png$/');
        Storage::disk('public')->assertExists($ruta);
    });

    test('dos subidas con el mismo nombre no se pisan', function () {
        $primera = datosDeOrganizacion($this->tarifa) + ['logo' => UploadedFile::fake()->image('logo.png')];
        $segunda = datosDeOrganizacion($this->tarifa, ['slug' => 'otra', 'nombre_organizacion' => 'Otra', 'admin_username' => 'otra.admin']) + ['logo' => UploadedFile::fake()->image('logo.png')];

        $this->post(route('organizaciones.store'), $primera);
        $this->post(route('organizaciones.store'), $segunda);

        $rutas = Organizacion::pluck('logo_path');
        expect($rutas->unique())->toHaveCount(2);
        $rutas->each(fn ($ruta) => Storage::disk('public')->assertExists($ruta));
    });

    test('la extensión sale del contenido, no del nombre que trae el cliente', function () {
        $original = UploadedFile::fake()->image('x.jpg'); // el temporal vive mientras exista el objeto
        $jpeg = archivoSubido('disfrazado.png', file_get_contents($original->getPathname()));

        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa) + ['logo' => $jpeg])->assertSessionHasNoErrors();

        expect(Organizacion::firstOrFail()->logo_path)->toMatch('/\.jpe?g$/');
    });

    test('un archivo que no es imagen se rechaza aunque se llame .png', function () {
        $falso = archivoSubido('logo.png', '<?php echo "hola"; ?>');

        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa) + ['logo' => $falso])->assertSessionHasErrors('logo');

        expect(session('errors')->first('logo'))->toBe('El logo debe ser una imagen PNG, JPG o WebP.')
            ->and(Organizacion::count())->toBe(0)
            ->and(Storage::disk('public')->allFiles())->toBeEmpty();
    });

    test('un SVG se rechaza: puede llevar scripts', function () {
        $svg = archivoSubido('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', 'image/svg+xml');

        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa) + ['logo' => $svg])->assertSessionHasErrors('logo');
        expect(Storage::disk('public')->allFiles())->toBeEmpty();
    });

    test('un PDF o un ejecutable se rechazan', function (string $nombre) {
        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa) + ['logo' => UploadedFile::fake()->create($nombre, 10)])
            ->assertSessionHasErrors('logo');
    })->with(['pdf' => 'logo.pdf', 'exe' => 'logo.exe', 'php' => 'logo.php']);

    test('una imagen de 2 MB entra y una de más se rechaza', function () {
        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa) + ['logo' => UploadedFile::fake()->image('justo.png')->size(2048)])
            ->assertSessionHasNoErrors();

        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa, ['slug' => 'grande']) + ['logo' => UploadedFile::fake()->image('grande.png')->size(2049)])
            ->assertSessionHasErrors('logo');

        expect(session('errors')->first('logo'))->toBe('El logo no puede pesar más de 2 MB.')
            ->and(Organizacion::count())->toBe(1);
    });

    test('si la validación falla no queda ningún archivo guardado', function () {
        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa, ['slug' => 'mal slug']) + ['logo' => UploadedFile::fake()->image('logo.png')])
            ->assertSessionHasErrors('slug');

        expect(Storage::disk('public')->allFiles())->toBeEmpty();
    });

    test('si no se sube logo, la organización queda sin él', function () {
        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa));

        expect(Organizacion::firstOrFail()->logo_path)->toBeNull();
    });

    test('si la base falla al guardar, el logo subido se borra para no dejar huérfanos', function () {
        // Fuerza el fallo después de guardar el archivo: el servicio se llama directo, sin validar.
        $servicio = app(OrganizacionService::class);
        Organizacion::factory()->deTarifa($this->tarifa)->create(['slug' => 'rota']);
        $datos = [
            'nombre_organizacion' => 'Rota', 'slug' => 'rota', // repetido: el UNIQUE lo rechaza
            'id_plan' => $this->tarifa->id_plan, 'id_modalidad' => $this->tarifa->id_modalidad,
            'logo' => UploadedFile::fake()->image('logo.png'),
        ] + datosDelAdministrador();

        expect(fn () => $servicio->crear($datos))->toThrow(QueryException::class);

        expect(Storage::disk('public')->allFiles())->toBeEmpty()->and(Organizacion::count())->toBe(1);
    });

    test('la ruta guardada es relativa al disco public, que es la que usa <x-ui.org-logo>', function () {
        $this->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa) + ['logo' => UploadedFile::fake()->image('logo.png')]);

        $organizacion = Organizacion::firstOrFail();

        expect($organizacion->logo_path)->not->toStartWith('/')->not->toContain('storage/')
            ->and(Storage::url($organizacion->logo_path))->toEndWith('/storage/'.$organizacion->logo_path);
    });
});

test('el formulario conserva lo escrito cuando hay errores, salvo el archivo', function () {
    $this->from(route('organizaciones.create'))
        ->post(route('organizaciones.store'), datosDeOrganizacion($this->tarifa, ['slug' => 'mal slug', 'nombre_organizacion' => 'Mi iglesia']));

    $this->get(route('organizaciones.create'))
        ->assertSee('value="Mi iglesia"', false)
        ->assertSee('value="mal slug"', false)
        ->assertSee('aria-invalid="true"', false);
});

test('la lista de planes del formulario no incluye los borrados', function () {
    $borrado = Plan::factory()->create(['nombre_plan' => 'Plan Fantasma']);
    $borrado->delete();

    $this->get(route('organizaciones.create'))->assertDontSee('Plan Fantasma');
});

test('«activa» desmarcada sigue desmarcada cuando el alta vuelve con un error', function () {
    $this->actingAs(User::factory()->superadministrador()->create());

    $html = $this->from(route('organizaciones.create'))->followingRedirects()
        ->post(route('organizaciones.store'), ['nombre_organizacion' => ''])
        ->assertOk()->getContent();

    expect($html)->toContain('name="activa"')->not->toMatch('#name="activa"[^>]*checked#');
});

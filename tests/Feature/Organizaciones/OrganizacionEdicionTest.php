<?php

use App\Models\Organizacion;
use App\Models\PlanTarifa;
use App\Models\User;
use App\Services\OrganizacionService;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Edición de organizaciones. La denegación a un usuario de organización se prueba
 * en Base/AutorizacionPlataformaTest; la edición de «solo la suya» (RF-M0-10)
 * entra con los roles.
 */
beforeEach(function () {
    Storage::fake('public');
    $this->superadmin = User::factory()->superadministrador()->create();
    $this->actingAs($this->superadmin);
    $this->tarifa = PlanTarifa::factory()->modalidad(2)->create();
    $this->organizacion = Organizacion::factory()->deTarifa($this->tarifa)->create([
        'nombre_organizacion' => 'Iglesia Central', 'slug' => 'iglesia-central',
        'correo_contacto' => 'a@b.test', 'telefono' => '2222-3333', 'fecha_vencimiento' => '2027-06-30',
    ]);
});

function datosEditadosDeOrganizacion(Organizacion $organizacion, array $cambios = []): array
{
    return array_merge([
        'nombre_organizacion' => $organizacion->nombre_organizacion,
        'correo_contacto' => $organizacion->correo_contacto,
        'telefono' => $organizacion->telefono,
        'id_plan' => $organizacion->id_plan,
        'id_modalidad' => $organizacion->id_modalidad,
        'fecha_vencimiento' => $organizacion->fecha_vencimiento?->toDateString(),
    ], $cambios);
}

function ponerLogo(Organizacion $organizacion, string $nombre = 'viejo.png'): string
{
    $ruta = UploadedFile::fake()->image($nombre)->store('logos', 'public');
    $organizacion->forceFill(['logo_path' => $ruta])->saveQuietly();

    return $ruta;
}

describe('el formulario', function () {
    test('trae los valores actuales y las listas con la selección', function () {
        $html = $this->get(route('organizaciones.edit', $this->organizacion))->assertOk()->getContent();

        expect($html)->toContain('value="Iglesia Central"')
            ->toContain('value="a@b.test"')
            ->toContain('value="2027-06-30"')
            ->toMatch('#<option value="'.$this->tarifa->id_plan.'" selected#')
            ->toMatch('#<option value="2" selected#');
    });

    test('muestra el slug como dato fijo, no como campo', function () {
        $this->get(route('organizaciones.edit', $this->organizacion))
            ->assertSee('iglesia-central')
            ->assertSee('no se puede cambiar')
            ->assertDontSee('name="slug"', false);
    });

    test('no ofrece cambiar el estado: activar y suspender es una acción aparte', function () {
        $this->get(route('organizaciones.edit', $this->organizacion))->assertDontSee('name="activa"', false);
    });

    test('«Quitar logo» solo aparece si hay logo', function () {
        $this->get(route('organizaciones.edit', $this->organizacion))->assertDontSee('Quitar logo');

        ponerLogo($this->organizacion);

        $this->get(route('organizaciones.edit', $this->organizacion->refresh()))->assertSee('Quitar logo')->assertSee('Logo de Iglesia Central');
    });

    test('una organización borrada o inexistente da 404', function () {
        $this->get(route('organizaciones.edit', 9999))->assertNotFound();

        $this->organizacion->delete();
        $this->get(route('organizaciones.edit', $this->organizacion->id_organizacion))->assertNotFound();
        $this->put(route('organizaciones.update', $this->organizacion->id_organizacion), datosEditadosDeOrganizacion($this->organizacion))->assertNotFound();
    });

    test('un visitante no puede editar', function () {
        auth()->logout();

        $this->get(route('organizaciones.edit', $this->organizacion))->assertRedirect(route('login'));
        $this->put(route('organizaciones.update', $this->organizacion), datosEditadosDeOrganizacion($this->organizacion, ['nombre_organizacion' => 'X']))
            ->assertRedirect(route('login'));
        expect($this->organizacion->refresh()->nombre_organizacion)->toBe('Iglesia Central');
    });
});

describe('guardar cambios', function () {
    test('los cambios se guardan, se atribuyen al actor y se vuelve al listado con el aviso', function () {
        $otro = User::factory()->superadministrador()->create();
        $this->actingAs($otro);

        $this->put(route('organizaciones.update', $this->organizacion), datosEditadosDeOrganizacion($this->organizacion, [
            'nombre_organizacion' => 'Iglesia Renovada', 'correo_contacto' => 'nuevo@b.test', 'telefono' => '9999-0000', 'fecha_vencimiento' => '2028-01-15',
        ]))->assertRedirect(route('organizaciones.index'))->assertSessionHas('ok');

        $organizacion = $this->organizacion->refresh();
        expect($organizacion->nombre_organizacion)->toBe('Iglesia Renovada')
            ->and($organizacion->correo_contacto)->toBe('nuevo@b.test')
            ->and($organizacion->telefono)->toBe('9999-0000')
            ->and($organizacion->fecha_vencimiento->toDateString())->toBe('2028-01-15')
            ->and($organizacion->updated_by)->toBe($otro->id)
            ->and($organizacion->created_by)->toBe($this->superadmin->id);
    });

    test('los campos opcionales vacíos se limpian', function () {
        $this->put(route('organizaciones.update', $this->organizacion), datosEditadosDeOrganizacion($this->organizacion, [
            'correo_contacto' => '', 'telefono' => '', 'fecha_vencimiento' => '',
        ]))->assertSessionHasNoErrors();

        $organizacion = $this->organizacion->refresh();
        expect($organizacion->correo_contacto)->toBeNull()->and($organizacion->telefono)->toBeNull()->and($organizacion->fecha_vencimiento)->toBeNull();
    });

    test('el slug no se puede cambiar por la petición', function () {
        $this->put(route('organizaciones.update', $this->organizacion), datosEditadosDeOrganizacion($this->organizacion, ['slug' => 'otro-slug']))
            ->assertSessionHasNoErrors();

        expect($this->organizacion->refresh()->slug)->toBe('iglesia-central');
    });

    test('el estado no se cambia por la petición', function () {
        $this->put(route('organizaciones.update', $this->organizacion), datosEditadosDeOrganizacion($this->organizacion, ['activa' => '0']));

        expect($this->organizacion->refresh()->activa)->toBeTrue();
    });

    test('el actor y el logo no se toman de la petición', function () {
        $this->put(route('organizaciones.update', $this->organizacion), datosEditadosDeOrganizacion($this->organizacion, [
            'nombre_organizacion' => 'Cambia para que haya update', 'created_by' => 999, 'updated_by' => 999, 'deleted_by' => 999, 'logo_path' => 'logos/robado.png',
        ]));

        $organizacion = $this->organizacion->refresh();
        expect($organizacion->created_by)->toBe($this->superadmin->id)
            ->and($organizacion->updated_by)->toBe($this->superadmin->id)
            ->and($organizacion->deleted_by)->toBeNull()
            ->and($organizacion->logo_path)->toBeNull();
    });

    test('los datos inválidos se rechazan y no cambian nada', function () {
        $this->put(route('organizaciones.update', $this->organizacion), datosEditadosDeOrganizacion($this->organizacion, [
            'nombre_organizacion' => '', 'correo_contacto' => 'no-es-correo', 'fecha_vencimiento' => 'mañana',
        ]))->assertSessionHasErrors(['nombre_organizacion', 'correo_contacto', 'fecha_vencimiento']);

        expect($this->organizacion->refresh()->nombre_organizacion)->toBe('Iglesia Central');
    });

    test('conservar el slug propio no choca con sí mismo', function () {
        $this->put(route('organizaciones.update', $this->organizacion), datosEditadosDeOrganizacion($this->organizacion))
            ->assertSessionHasNoErrors();
    });
});

describe('plan y modalidad', function () {
    test('se puede pasar a otra modalidad que el plan ofrece', function () {
        $anual = PlanTarifa::factory()->modalidad(3)->create(['id_plan' => $this->tarifa->id_plan]);

        $this->put(route('organizaciones.update', $this->organizacion), datosEditadosDeOrganizacion($this->organizacion, ['id_modalidad' => $anual->id_modalidad]))
            ->assertSessionHasNoErrors();

        expect($this->organizacion->refresh()->id_modalidad)->toBe(3);
    });

    test('se puede pasar a otro plan con tarifa en la modalidad', function () {
        $otra = PlanTarifa::factory()->modalidad(2)->create();

        $this->put(route('organizaciones.update', $this->organizacion), datosEditadosDeOrganizacion($this->organizacion, ['id_plan' => $otra->id_plan]))
            ->assertSessionHasNoErrors();

        expect($this->organizacion->refresh()->id_plan)->toBe($otra->id_plan);
    });

    test('una pareja sin tarifa se rechaza y la organización no cambia (RF-M0-04)', function () {
        PlanTarifa::factory()->modalidad(3)->make(); // la modalidad Anual existe, pero no para este plan

        $this->put(route('organizaciones.update', $this->organizacion), datosEditadosDeOrganizacion($this->organizacion, ['id_modalidad' => 3]))
            ->assertSessionHasErrors('id_modalidad');

        expect(session('errors')->first('id_modalidad'))->toContain('no tiene una tarifa en esa modalidad')
            ->and($this->organizacion->refresh()->id_modalidad)->toBe(2);
    });

    test('un plan inexistente o borrado se rechaza', function () {
        $this->put(route('organizaciones.update', $this->organizacion), datosEditadosDeOrganizacion($this->organizacion, ['id_plan' => 9999]))
            ->assertSessionHasErrors('id_plan');
    });
});

describe('el logo', function () {
    test('un logo nuevo reemplaza al anterior y el archivo viejo se borra', function () {
        $vieja = ponerLogo($this->organizacion);

        $this->put(route('organizaciones.update', $this->organizacion), datosEditadosDeOrganizacion($this->organizacion) + ['logo' => UploadedFile::fake()->image('nuevo.png')])
            ->assertSessionHasNoErrors();

        $nueva = $this->organizacion->refresh()->logo_path;
        expect($nueva)->not->toBe($vieja)->toStartWith('logos/')->not->toContain('nuevo');
        Storage::disk('public')->assertExists($nueva);
        Storage::disk('public')->assertMissing($vieja);
    });

    test('sin logo nuevo el actual se conserva', function () {
        $actual = ponerLogo($this->organizacion);

        $this->put(route('organizaciones.update', $this->organizacion), datosEditadosDeOrganizacion($this->organizacion, ['nombre_organizacion' => 'Otro nombre']));

        expect($this->organizacion->refresh()->logo_path)->toBe($actual);
        Storage::disk('public')->assertExists($actual);
    });

    test('«Quitar logo» lo elimina de la base y del disco', function () {
        $actual = ponerLogo($this->organizacion);

        $this->put(route('organizaciones.update', $this->organizacion), datosEditadosDeOrganizacion($this->organizacion, ['quitar_logo' => '1']));

        expect($this->organizacion->refresh()->logo_path)->toBeNull();
        Storage::disk('public')->assertMissing($actual);
    });

    test('si se sube uno nuevo y también se marca quitar, gana el nuevo', function () {
        ponerLogo($this->organizacion);

        $this->put(route('organizaciones.update', $this->organizacion), datosEditadosDeOrganizacion($this->organizacion, ['quitar_logo' => '1']) + ['logo' => UploadedFile::fake()->image('n.png')]);

        expect($this->organizacion->refresh()->logo_path)->not->toBeNull();
    });

    test('un logo inválido se rechaza y el actual queda intacto', function () {
        $actual = ponerLogo($this->organizacion);

        $this->put(route('organizaciones.update', $this->organizacion), datosEditadosDeOrganizacion($this->organizacion) + ['logo' => UploadedFile::fake()->create('logo.pdf', 10)])
            ->assertSessionHasErrors('logo');

        expect($this->organizacion->refresh()->logo_path)->toBe($actual);
        Storage::disk('public')->assertExists($actual);
        expect(Storage::disk('public')->allFiles())->toHaveCount(1);
    });

    test('un logo que supera 2 MB se rechaza', function () {
        $this->put(route('organizaciones.update', $this->organizacion), datosEditadosDeOrganizacion($this->organizacion) + ['logo' => UploadedFile::fake()->image('g.png')->size(2049)])
            ->assertSessionHasErrors('logo');
    });

    test('si la base falla al actualizar, el logo nuevo se descarta y el anterior sigue', function () {
        $actual = ponerLogo($this->organizacion);

        expect(fn () => app(OrganizacionService::class)->actualizar($this->organizacion, [
            'id_plan' => 9999, 'id_modalidad' => 9999, 'logo' => UploadedFile::fake()->image('nuevo.png'),
        ]))->toThrow(QueryException::class);

        Storage::disk('public')->assertExists($actual);
        expect(Storage::disk('public')->allFiles())->toHaveCount(1)->and($this->organizacion->fresh()->logo_path)->toBe($actual);
    });
});

test('el listado ofrece el enlace Editar', function () {
    $this->get(route('organizaciones.index'))->assertSee(route('organizaciones.edit', $this->organizacion), false);
});

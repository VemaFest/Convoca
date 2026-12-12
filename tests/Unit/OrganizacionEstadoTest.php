<?php

use App\Models\Organizacion;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Primera prueba unitaria del proyecto: `Organizacion::estado()` es una función pura de
 * (activa, fecha_vencimiento, modalidad, hoy). Sin HTTP ni base de datos: el modelo se arma en
 * memoria. Arranca la aplicación solo para leer `config/convoca.php` y la hora.
 *
 * Ahora tiene dos consumidores —el badge del listado y el middleware de RF-MT-06—, así que
 * sus casos de borde son los de las dos cosas a la vez.
 */
uses(TestCase::class);

const MENSUAL = 2;
const ANUAL = 3;
const GRATUITO = 1;
const POR_EVENTO = 4;

beforeEach(function () {
    Carbon::setTestNow('2026-12-12 15:30:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

function organizacionDe(int $modalidad, ?string $vence, bool $activa = true): Organizacion
{
    return new Organizacion(['activa' => $activa, 'id_modalidad' => $modalidad, 'fecha_vencimiento' => $vence]);
}

describe('prioridad', function () {
    test('una organización desactivada es Inactiva aunque también esté vencida', function () {
        expect(organizacionDe(MENSUAL, '2020-01-01', activa: false)->estado())->toBe('Inactiva')
            ->and(organizacionDe(MENSUAL, null, activa: false)->estado())->toBe('Inactiva')
            ->and(organizacionDe(MENSUAL, '2030-01-01', activa: false)->estado())->toBe('Inactiva');
    });

    test('sin fecha de vencimiento no vence nunca: Activa', function () {
        expect(organizacionDe(MENSUAL, null)->estado())->toBe('Activa')
            ->and(organizacionDe(ANUAL, null)->estado())->toBe('Activa');
    });
});

describe('el borde del vencimiento', function () {
    test('vence al terminar el día de la fecha: ese día todavía no está Vencida', function () {
        expect(organizacionDe(MENSUAL, '2026-12-12')->estado())->toBe('Plan por vencer')
            ->and(organizacionDe(MENSUAL, '2026-12-11')->estado())->toBe('Vencida');
    });

    test('la hora del día no mueve el borde', function () {
        Carbon::setTestNow('2026-12-12 00:00:01');
        expect(organizacionDe(MENSUAL, '2026-12-12')->estado())->toBe('Plan por vencer');

        Carbon::setTestNow('2026-12-12 23:59:59');
        expect(organizacionDe(MENSUAL, '2026-12-12')->estado())->toBe('Plan por vencer')
            ->and(organizacionDe(MENSUAL, '2026-12-11')->estado())->toBe('Vencida');
    });
});

describe('el umbral de «Plan por vencer» depende de la modalidad', function () {
    test('mensual: 7 días, incluido el borde', function () {
        expect(organizacionDe(MENSUAL, '2026-12-19')->estado())->toBe('Plan por vencer') // faltan 7
            ->and(organizacionDe(MENSUAL, '2026-12-20')->estado())->toBe('Activa');       // faltan 8
    });

    test('anual: 30 días, incluido el borde', function () {
        expect(organizacionDe(ANUAL, '2027-01-11')->estado())->toBe('Plan por vencer') // faltan 30
            ->and(organizacionDe(ANUAL, '2027-01-12')->estado())->toBe('Activa');       // faltan 31
    });

    test('gratuito y por evento no tienen umbral: nunca están por vencer, solo vencen', function () {
        foreach ([GRATUITO, POR_EVENTO] as $modalidad) {
            expect(organizacionDe($modalidad, '2026-12-12')->estado())->toBe('Activa')
                ->and(organizacionDe($modalidad, '2026-12-13')->estado())->toBe('Activa')
                ->and(organizacionDe($modalidad, '2026-12-11')->estado())->toBe('Vencida');
        }
    });

    test('el mismo día cambia de estado según la modalidad', function () {
        $vence = '2027-01-05'; // faltan 24 días

        expect(organizacionDe(MENSUAL, $vence)->estado())->toBe('Activa')
            ->and(organizacionDe(ANUAL, $vence)->estado())->toBe('Plan por vencer');
    });
});

describe('el acceso (RF-MT-06) sale de la misma función', function () {
    test('Inactiva y Vencida niegan; Activa y Plan por vencer permiten', function () {
        expect(organizacionDe(MENSUAL, null, activa: false)->permiteAcceso())->toBeFalse()
            ->and(organizacionDe(MENSUAL, '2026-12-11')->permiteAcceso())->toBeFalse()
            ->and(organizacionDe(MENSUAL, '2026-12-12')->permiteAcceso())->toBeTrue()  // Plan por vencer
            ->and(organizacionDe(MENSUAL, '2027-06-01')->permiteAcceso())->toBeTrue()  // Activa
            ->and(organizacionDe(MENSUAL, null)->permiteAcceso())->toBeTrue();
    });

    test('el motivo dice por qué y cuándo venció; si se permite, no hay motivo', function () {
        expect(organizacionDe(MENSUAL, null, activa: false)->motivoDeNegacion())->toContain('suspendida')
            ->and(organizacionDe(MENSUAL, '2026-12-11')->motivoDeNegacion())->toContain('venció el 11/12/2026')
            ->and(organizacionDe(MENSUAL, '2026-12-12')->motivoDeNegacion())->toBeNull();
    });

    test('para todo estado, permiteAcceso concuerda con estado()', function () {
        $casos = [
            [MENSUAL, null, true], [MENSUAL, '2026-12-12', true], [MENSUAL, '2026-12-11', true], [ANUAL, '2027-01-11', true],
            [ANUAL, '2027-01-12', true], [GRATUITO, '2026-12-11', true], [MENSUAL, '2030-01-01', false],
        ];

        foreach ($casos as [$modalidad, $vence, $activa]) {
            $organizacion = organizacionDe($modalidad, $vence, $activa);

            expect($organizacion->permiteAcceso())->toBe(in_array($organizacion->estado(), ['Activa', 'Plan por vencer'], true));
        }
    });
});

describe('el tono del badge', function () {
    test('sale de config/convoca.php según el estado', function () {
        expect(organizacionDe(MENSUAL, null, activa: false)->tonoEstado())->toBe('neutral')
            ->and(organizacionDe(MENSUAL, null)->tonoEstado())->toBe('success')
            ->and(organizacionDe(MENSUAL, '2026-12-12')->tonoEstado())->toBe('warning')
            ->and(organizacionDe(MENSUAL, '2026-12-11')->tonoEstado())->toBe('danger');
    });
});

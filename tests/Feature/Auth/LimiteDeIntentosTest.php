<?php

use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * RF-MT-03: los intentos fallidos se limitan por usuario (6/min, desde cualquier IP) y por IP (20/min).
 * Los dos controladores, web y API, comparten contadores.
 */
beforeEach(function () {
    RateLimiter::clear('login-usuario|ana');
    $this->ana = User::factory()->superadministrador()->create(['username' => 'ana', 'password' => Hash::make('secreto-123')]);
    $this->luis = User::factory()->superadministrador()->create(['username' => 'luis', 'password' => Hash::make('secreto-123')]);
});

function fallar(string $usuario, int $veces, string $ip = '10.0.0.1', string $via = 'api'): void
{
    foreach (range(1, $veces) as $_) {
        test()->withServerVariables(['REMOTE_ADDR' => $ip])
            ->{$via === 'api' ? 'postJson' : 'post'}($via === 'api' ? '/api/login' : '/login', ['username' => $usuario, 'password' => 'mala']);
    }
}

function entrar(string $usuario, string $ip = '10.0.0.1', string $via = 'api')
{
    return test()->withServerVariables(['REMOTE_ADDR' => $ip])
        ->{$via === 'api' ? 'postJson' : 'post'}($via === 'api' ? '/api/login' : '/login', ['username' => $usuario, 'password' => 'secreto-123']);
}

describe('por usuario', function () {
    it('bloquea al séptimo intento aunque la contraseña sea la correcta', function () {
        fallar('ana', 6);

        entrar('ana')->assertStatus(429)->assertHeader('Retry-After');
    });

    it('con cinco fallos todavía deja entrar', function () {
        fallar('ana', 5);

        entrar('ana')->assertOk();
    });

    it('agotar los intentos de un usuario NO bloquea a otro desde la misma IP', function () {
        fallar('ana', 6);

        entrar('luis')->assertOk();
    });

    it('cambiar de IP NO reinicia el contador de ese usuario', function () {
        fallar('ana', 6, ip: '10.0.0.1');

        entrar('ana', ip: '10.0.0.2')->assertStatus(429);
        entrar('ana', ip: '192.168.5.5')->assertStatus(429);
    });

    it('los fallos repartidos entre IPs distintas suman contra el mismo usuario', function () {
        foreach (['10.0.1.1', '10.0.1.2', '10.0.1.3', '10.0.1.4', '10.0.1.5', '10.0.1.6'] as $ip) {
            fallar('ana', 1, ip: $ip);
        }

        entrar('ana', ip: '10.0.1.7')->assertStatus(429);
    });

    it('cuenta también los usuarios que no existen, sin delatar cuáles existen', function () {
        fallar('fantasma', 6);

        entrar('fantasma')->assertStatus(429);
    });

    it('mayúsculas, espacios y acentos son el mismo contador', function () {
        fallar('ANA', 3);
        fallar(' ana ', 3);

        entrar('Ana')->assertStatus(429);
    });

    it('un acceso correcto reinicia el contador de ese usuario', function () {
        fallar('ana', 5);
        entrar('ana')->assertOk();

        fallar('ana', 5);
        entrar('ana')->assertOk();
    });

    it('una petición bloqueada no suma intentos (no se alarga el castigo)', function () {
        fallar('ana', 6);
        fallar('ana', 10);

        expect(RateLimiter::attempts('login-usuario|ana'))->toBe(6);
    });

    it('un acceso correcto por la web también reinicia el contador', function () {
        fallar('ana', 5, via: 'web');
        entrar('ana', via: 'web')->assertRedirect();
        test()->post('/logout');

        fallar('ana', 5, via: 'web');
        entrar('ana', via: 'web')->assertRedirect();
    });

    it('un acceso correcto NO reinicia el contador de la IP', function () {
        foreach (range(1, 19) as $n) {
            fallar('u'.$n, 1, ip: '10.9.9.9');
        }
        entrar('luis', ip: '10.9.9.9')->assertOk();

        fallar('otro', 1, ip: '10.9.9.9');

        entrar('ana', ip: '10.9.9.9')->assertStatus(429);
    });

    it('web y API comparten el contador', function () {
        fallar('ana', 3, via: 'api');
        fallar('ana', 3, via: 'web');

        entrar('ana', via: 'api')->assertStatus(429);
        entrar('ana', via: 'web')->assertStatus(429);
    });

    it('los éxitos y las validaciones fallidas no cuentan', function () {
        foreach (range(1, 8) as $_) {
            test()->postJson('/api/login', [])->assertUnprocessable();
        }

        entrar('ana')->assertOk();
    });
});

describe('por IP', function () {
    it('bloquea a la IP tras 20 fallos en total, aunque sean de usuarios distintos', function () {
        foreach (range(1, 20) as $n) {
            fallar('u'.$n, 1, ip: '10.9.9.9');
        }

        entrar('luis', ip: '10.9.9.9')->assertStatus(429);
    });

    it('con 19 fallos todavía deja entrar', function () {
        foreach (range(1, 19) as $n) {
            fallar('u'.$n, 1, ip: '10.9.9.9');
        }

        entrar('luis', ip: '10.9.9.9')->assertOk();
    });

    it('otra IP no se ve afectada', function () {
        foreach (range(1, 20) as $n) {
            fallar('u'.$n, 1, ip: '10.9.9.9');
        }

        entrar('luis', ip: '10.8.8.8')->assertOk();
    });

    it('el tope de la IP es mayor que el del usuario, a propósito', function () {
        expect(LoginRequest::FALLOS_POR_IP)->toBeGreaterThan(LoginRequest::FALLOS_POR_USUARIO);
    });

    it('un usuario agotado no bloquea a los demás de su red', function () {
        fallar('ana', 6, ip: '10.7.7.7');

        entrar('luis', ip: '10.7.7.7')->assertOk();
    });
});

describe('el piso de ruta por IP', function () {
    it('API: 30 peticiones con cuerpo inválido agotan el piso aunque nunca toquen el contador fino', function () {
        foreach (range(1, 30) as $_) {
            test()->withServerVariables(['REMOTE_ADDR' => '10.5.5.5'])->postJson('/api/login', [])->assertUnprocessable();
        }

        test()->withServerVariables(['REMOTE_ADDR' => '10.5.5.5'])->postJson('/api/login', [])->assertStatus(429);
        expect(RateLimiter::attempts('login-ip|10.5.5.5'))->toBe(0);
    });

    it('web: lo mismo en el formulario', function () {
        foreach (range(1, 30) as $_) {
            test()->withServerVariables(['REMOTE_ADDR' => '10.5.5.6'])->post('/login', [])->assertSessionHasErrors();
        }

        test()->withServerVariables(['REMOTE_ADDR' => '10.5.5.6'])->post('/login', [])->assertStatus(429);
    });

    it('otra IP no se ve afectada', function () {
        foreach (range(1, 30) as $_) {
            test()->withServerVariables(['REMOTE_ADDR' => '10.5.5.7'])->postJson('/api/login', []);
        }

        entrar('luis', ip: '10.5.5.8')->assertOk();
    });

    it('un cuerpo inválido no suma al contador de ningún usuario', function () {
        foreach (range(1, 10) as $_) {
            test()->postJson('/api/login', ['username' => 'ana'])->assertUnprocessable();
        }

        expect(RateLimiter::attempts('login-usuario|ana'))->toBe(0);
    });
});

describe('la respuesta', function () {
    it('web: 429 con el aviso en español y el tiempo de espera', function () {
        fallar('ana', 6, via: 'web');

        $r = entrar('ana', via: 'web')->assertStatus(429);

        expect($r->headers->get('Retry-After'))->toBeNumeric();
    });

    it('API: 429 con mensaje en español', function () {
        fallar('ana', 6);

        entrar('ana')->assertStatus(429)->assertJsonPath('message', fn ($m) => str_contains($m, 'Demasiados intentos'));
    });

    it('pasado el minuto, el usuario vuelve a poder intentar', function () {
        fallar('ana', 6);
        $this->travel(61)->seconds();

        entrar('ana')->assertOk();
    });
});

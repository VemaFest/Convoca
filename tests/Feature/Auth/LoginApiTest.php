<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->user = User::factory()->superadministrador()->create([
        'username' => 'ana',
        'password' => Hash::make('secreto-123'),
    ]);
});

test('el login con credenciales válidas entrega un token de dos horas', function () {
    $this->freezeTime();

    $response = $this->postJson('/api/login', ['username' => 'ana', 'password' => 'secreto-123']);

    $response->assertOk()
        ->assertJsonStructure(['token', 'token_type', 'expires_at'])
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('expires_at', now()->addHours(2)->toIso8601String());

    expect($this->user->tokens()->count())->toBe(1);
    expect($this->user->tokens()->first()->expires_at->timestamp)->toBe(now()->addHours(2)->timestamp);
});

test('el login rechaza una contraseña incorrecta con un error genérico', function () {
    $this->postJson('/api/login', ['username' => 'ana', 'password' => 'otra'])
        ->assertUnauthorized()
        ->assertExactJson(['message' => 'Credenciales inválidas.']);
});

test('el login con un usuario inexistente da el mismo error genérico', function () {
    $this->postJson('/api/login', ['username' => 'nadie', 'password' => 'secreto-123'])
        ->assertUnauthorized()
        ->assertExactJson(['message' => 'Credenciales inválidas.']);
});

test('el login exige usuario y contraseña', function () {
    $this->postJson('/api/login', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['username', 'password']);
});

test('el login se limita a seis intentos por minuto', function () {
    foreach (range(1, 6) as $intento) {
        $this->postJson('/api/login', ['username' => 'ana', 'password' => 'mala'])->assertUnauthorized();
    }

    $this->postJson('/api/login', ['username' => 'ana', 'password' => 'secreto-123'])
        ->assertStatus(429);
});

test('me sin token responde 401', function () {
    $this->getJson('/api/me')->assertUnauthorized();
});

test('me con token válido devuelve al usuario sin datos sensibles', function () {
    $token = $this->postJson('/api/login', ['username' => 'ana', 'password' => 'secreto-123'])
        ->json('token');

    $this->withToken($token)->getJson('/api/me')
        ->assertOk()
        ->assertJsonPath('data.username', 'ana')
        ->assertJsonMissingPath('data.password');
});

test('logout revoca solo el token actual', function () {
    $tokenA = $this->user->createToken('a')->plainTextToken;
    $this->user->createToken('b');

    $this->withToken($tokenA)->postJson('/api/logout')->assertOk();

    expect($this->user->tokens()->count())->toBe(1);
    expect($this->user->tokens()->first()->name)->toBe('b');
});

test('logout sin token responde 401', function () {
    $this->postJson('/api/logout')->assertUnauthorized();
});

test('un token vencido deja de servir', function () {
    $token = $this->postJson('/api/login', ['username' => 'ana', 'password' => 'secreto-123'])
        ->json('token');

    $this->travel(2)->hours();
    $this->travel(1)->minutes();

    $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
});

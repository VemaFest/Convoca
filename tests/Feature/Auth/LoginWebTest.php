<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->user = User::factory()->superadministrador()->create([
        'username' => 'ana',
        'password' => Hash::make('secreto-123'),
    ]);
});

test('el formulario de login se muestra a un visitante', function () {
    $this->get('/login')->assertOk()->assertSee('Iniciar sesión');
});

test('un visitante no entra al área privada', function () {
    $this->get('/inicio')->assertRedirect(route('login'));
});

test('el login válido abre sesión y lleva al inicio', function () {
    $this->post('/login', ['username' => 'ana', 'password' => 'secreto-123'])
        ->assertRedirect(route('inicio'));

    $this->assertAuthenticatedAs($this->user);
    $this->get('/inicio')->assertOk()->assertSee($this->user->name);
});

test('el login inválido no abre sesión y conserva solo el usuario', function () {
    $this->from('/login')
        ->post('/login', ['username' => 'ana', 'password' => 'mala'])
        ->assertRedirect('/login')
        ->assertSessionHasErrors('username')
        ->assertSessionHasInput('username', 'ana')
        ->assertSessionMissing('_old_input.password');

    $this->assertGuest();
});

test('el login regenera el identificador de sesión', function () {
    $this->get('/login');
    $antes = session()->getId();

    $this->post('/login', ['username' => 'ana', 'password' => 'secreto-123']);

    expect(session()->getId())->not->toBe($antes);
});

test('el logout cierra la sesión', function () {
    $this->actingAs($this->user)->post('/logout')->assertRedirect(route('login'));

    $this->assertGuest();
});

test('un visitante autenticado no ve el formulario de login', function () {
    $this->actingAs($this->user)->get('/login')->assertRedirect();
});

test('el login web se limita a seis intentos por minuto', function () {
    foreach (range(1, 6) as $intento) {
        $this->post('/login', ['username' => 'ana', 'password' => 'mala']);
    }

    $this->post('/login', ['username' => 'ana', 'password' => 'secreto-123'])->assertStatus(429);
});

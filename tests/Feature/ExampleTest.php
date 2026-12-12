<?php

test('un visitante sin sesión es enviado al login', function () {
    $this->get('/')->assertRedirect('/inicio');

    $this->get('/inicio')->assertRedirect(route('login'));
});

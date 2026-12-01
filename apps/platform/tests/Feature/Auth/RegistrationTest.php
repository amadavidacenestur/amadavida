<?php

use Laravel\Fortify\Features;

test('the former public registration URL leads to first contact', function () {
    expect(Features::enabled(Features::registration()))->toBeFalse();

    $this->get('/register')->assertRedirect(route('intake.create'));
});

test('posting to the former registration URL cannot create an account', function () {
    $this->post('/register', [
        'name' => 'Persona ficticia',
        'email' => 'persona@example.test',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertMethodNotAllowed();

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
});

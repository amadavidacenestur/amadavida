<?php

use App\Models\User;

test('the system root redirects guests to login', function () {
    $this->get(route('home'))->assertRedirect(route('login'));
});

test('the system root redirects signed-in users to the panel', function () {
    $this->actingAs(User::factory()->create())->get(route('home'))->assertRedirect(route('dashboard'));
});

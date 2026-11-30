<?php

use App\Enums\UserRole;
use App\Models\User;

test('public registration cannot assign an internal role', function () {
    $this->post(route('register.store'), [
        'name' => 'Solicitante ficticio',
        'email' => 'solicitante@example.test',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => UserRole::Assistant->value,
    ])->assertRedirect(route('dashboard', absolute: false));

    expect(User::query()->where('email', 'solicitante@example.test')->firstOrFail()->role)
        ->toBe(UserRole::Applicant);
});

test('each verified role can access only its scheduling area', function () {
    $routes = [
        UserRole::Applicant->value => 'agenda.appointments',
        UserRole::Professional->value => 'agenda.availability',
        UserRole::Assistant->value => 'agenda.payments',
    ];

    foreach (UserRole::cases() as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]));

        foreach ($routes as $expectedRole => $route) {
            $this->get(route($route))->assertStatus($role->value === $expectedRole ? 200 : 403);
        }
    }
});

test('scheduling areas require authentication and verified email', function () {
    $this->get(route('agenda.appointments'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('agenda.appointments'))
        ->assertRedirect(route('verification.notice'));
});

<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('the client panel shows only their upcoming and payable appointments', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-02 12:00:00 UTC'));
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $client = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $other = User::factory()->create();
    $defaults = [
        'client_id' => $client->id,
        'professional_id' => $professional->id,
        'created_by' => $client->id,
        'starts_at' => '2026-12-05 14:00:00',
        'ends_at' => '2026-12-05 15:00:00',
    ];
    $upcoming = Appointment::query()->create($defaults + ['status' => 'confirmed']);
    $pending = Appointment::query()->create($defaults + ['status' => 'held', 'held_until' => '2026-12-02 13:00:00']);
    Appointment::query()->create($defaults + ['status' => 'held', 'held_until' => '2026-12-02 11:00:00']);
    Appointment::query()->create(array_replace($defaults, ['status' => 'confirmed', 'client_id' => $other->id]));
    Appointment::query()->create(array_replace($defaults, ['status' => 'confirmed', 'starts_at' => '2026-11-30 14:00:00']));

    $this->actingAs($client)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('clientDashboard.professional', $professional->name)
        ->has('clientDashboard.upcoming', 1)
        ->where('clientDashboard.upcoming.0.id', $upcoming->id)
        ->has('clientDashboard.pending', 1)
        ->where('clientDashboard.pending.0.id', $pending->id));
});

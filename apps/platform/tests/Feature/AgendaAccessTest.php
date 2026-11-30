<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\AccountInvitation;
use Database\Seeders\AdministratorSeeder;
use Illuminate\Support\Facades\Notification;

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

test('the seeder creates the support administrator without replacing an existing password', function () {
    $this->seed(AdministratorSeeder::class);

    $user = User::query()->where('email', 'soporte@amadavida.com')->sole();
    expect($user->name)->toBe('Soporte Amada Vida');
    expect($user->role)->toBe(UserRole::Administrator);
    expect($user->hasVerifiedEmail())->toBeFalse();

    $hash = $user->password;
    $this->seed(AdministratorSeeder::class);
    expect($user->refresh()->password)->toBe($hash);
});

test('the seeder refuses to promote a non-administrator with the support email', function () {
    $existing = User::factory()->create(['email' => 'SOPORTE@AMADAVIDA.COM']);

    expect(fn () => $this->seed(AdministratorSeeder::class))
        ->toThrow(RuntimeException::class);
    expect($existing->refresh()->role)->toBe(UserRole::Applicant);
});

test('staff accounts have a server-assigned role and receive an invitation', function () {
    Notification::fake();

    $assignments = [
        [UserRole::Administrator, UserRole::Assistant],
        [UserRole::Assistant, UserRole::Professional],
        [UserRole::Assistant, UserRole::Applicant],
    ];

    foreach ($assignments as [$creator, $target]) {
        $this->actingAs(User::factory()->create(['role' => $creator]));
        $email = $target->value.'@example.test';

        $this->get(route('staff.create'))->assertOk();
        $this->post(route('staff.store'), [
            'name' => 'Personal ficticio',
            'email' => $email,
            'role' => $target->value,
        ])->assertRedirect(route('staff.create'));

        $created = User::query()->where('email', $email)->firstOrFail();
        expect($created->role)->toBe($target);
        expect($created->hasVerifiedEmail())->toBeFalse();
        Notification::assertSentTo($created, AccountInvitation::class);
    }
});

test('public and professional accounts cannot create staff', function () {
    foreach ([UserRole::Applicant, UserRole::Professional] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]));
        $this->get(route('staff.create'))->assertForbidden();
        $this->post(route('staff.store'), [
            'name' => 'Personal ficticio',
            'email' => 'denegado@example.test',
        ])->assertForbidden();
    }

    $this->assertDatabaseMissing('users', ['email' => 'denegado@example.test']);
});

test('an assistant cannot create another assistant or an administrator', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Assistant]));

    foreach ([UserRole::Assistant, UserRole::Administrator] as $role) {
        $this->postJson(route('staff.store'), [
            'name' => 'Test Account',
            'email' => 'forbidden@example.test',
            'role' => $role->value,
        ])->assertUnprocessable()->assertJsonValidationErrors('role');
    }

    $this->assertDatabaseMissing('users', ['email' => 'forbidden@example.test']);
});

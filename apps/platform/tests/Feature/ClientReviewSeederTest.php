<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\IntakeRequest;
use App\Models\User;
use Database\Seeders\ClientReviewSeeder;
use Illuminate\Support\Facades\Notification;

test('client review data can be seeded repeatedly without resetting access or sending notifications', function () {
    Notification::fake();

    $this->seed(ClientReviewSeeder::class);
    $client = User::query()->where('email', 'cliente@demo.amadavida.test')->sole();
    $professional = User::query()->where('email', 'profesional@demo.amadavida.test')->sole();
    $assistant = User::query()->where('email', 'asistente@demo.amadavida.test')->sole();
    $password = $client->password;

    expect($client->assigned_professional_id)->toBe($professional->id)
        ->and($client->role)->toBe(UserRole::Applicant)
        ->and($professional->role)->toBe(UserRole::Professional)
        ->and($assistant->role)->toBe(UserRole::Assistant);

    foreach ([$client, $professional, $assistant] as $user) {
        expect($user->hasVerifiedEmail())->toBeTrue();
    }

    $this->seed(ClientReviewSeeder::class);
    expect($client->refresh()->password)->toBe($password)
        ->and(User::query()->count())->toBe(3)
        ->and(IntakeRequest::query()->count())->toBe(2)
        ->and(Appointment::query()->where('status', Appointment::REGISTERED)->count())->toBe(1)
        ->and(Appointment::query()->where('status', Appointment::CONFIRMED)->count())->toBe(1);
    Notification::assertNothingSent();
});

test('client review data is blocked in production', function () {
    $this->app->instance('env', 'production');

    expect(fn () => (new ClientReviewSeeder)->run())->toThrow(RuntimeException::class);
    $this->assertDatabaseCount('users', 0);
});

<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\AccountInvitation;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

test('a welcome invitation sets the password and verifies the email exactly once', function () {
    Notification::fake();
    Event::fake([Verified::class]);

    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $this->actingAs($administrator)->post(route('staff.store'), [
        'name' => 'Test Assistant',
        'email' => 'assistant@example.test',
        'role' => UserRole::Assistant->value,
    ])->assertRedirect(route('staff.create'));

    $user = User::query()->where('email', 'assistant@example.test')->sole();
    Notification::assertNotSentTo($user, ResetPassword::class);
    $notification = Notification::sent($user, AccountInvitation::class)->sole();
    $url = $notification->toMail($user)->actionUrl;
    $this->post(route('logout'));

    $this->get($url)->assertOk();
    $this->from($url)->post($url, ['password' => 'new-password-123', 'password_confirmation' => 'different'])
        ->assertSessionHasErrors('password');
    expect($user->refresh()->hasVerifiedEmail())->toBeFalse();

    $credentials = ['password' => 'new-password-123', 'password_confirmation' => 'new-password-123'];
    $this->post($url, $credentials)->assertRedirect(route('login'));
    expect($user->refresh()->hasVerifiedEmail())->toBeTrue();
    expect(Hash::check($credentials['password'], $user->password))->toBeTrue();
    Event::assertDispatched(Verified::class);

    $this->get($url)->assertForbidden();
    $this->post($url, $credentials)->assertForbidden();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => $credentials['password']])
        ->assertRedirect(route('dashboard', absolute: false));
    $this->get(route('agenda.payments'))->assertOk();
});

test('activation rejects expired links and links with altered parameters', function () {
    $user = User::factory()->unverified()->create();
    $url = (new AccountInvitation)->toMail($user)->actionUrl;

    $this->get($url.'&unexpected=1')->assertForbidden();
    $this->travel(25)->hours();
    $this->get($url)->assertForbidden();

    expect($user->refresh()->hasVerifiedEmail())->toBeFalse();
});

test('patients enter a unique ten-digit identification number during activation and can update their profile', function () {
    $user = User::factory()->unverified()->create(['role' => UserRole::Applicant]);
    $url = (new AccountInvitation)->toMail($user)->actionUrl;
    $credentials = ['password' => 'new-password-123', 'password_confirmation' => 'new-password-123'];
    $anotherPatient = User::factory()->create();
    $anotherPatient->forceFill(['identity_number' => '0123456780'])->save();

    foreach (['0123456780', '123456789', '012345678x'] as $invalid) {
        $this->postJson($url, $credentials + ['identification' => ['identity_number' => $invalid]])
            ->assertUnprocessable()->assertJsonValidationErrors('identification.identity_number');
    }

    $this->post($url, $credentials + ['identification' => [
        'identity_number' => '0123456789',
        'birth_date' => '1993-05-20',
        'sex' => 'Femenino',
        'gender' => 'No binario',
        'education' => 'Superior universitaria',
    ]])->assertRedirect(route('login'));

    expect($user->refresh()->hasVerifiedEmail())->toBeTrue()
        ->and($user->identity_number)->toBe('0123456789')
        ->and($user->patient_identification['birth_date'])->toBe('1993-05-20')
        ->and($user->toArray())->not->toHaveKey('identity_number')
        ->and($user->toArray())->not->toHaveKey('patient_identification');

    $this->actingAs($user)->put(route('profile.identification'), [
        'identification' => ['identity_number' => '0123456789', 'residence' => 'Quito'],
    ])->assertRedirect(route('profile.edit'));
    expect($user->refresh()->patient_identification['residence'])->toBe('Quito');
});

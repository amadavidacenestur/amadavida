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

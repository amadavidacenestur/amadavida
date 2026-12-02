<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('successful authentication records the last login shown only to administrators', function () {
    $client = User::factory()->create();
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $this->travelTo(now()->startOfSecond());

    expect($client->last_login_at)->toBeNull();
    $this->post(route('login.store'), [
        'email' => $client->email,
        'password' => 'password',
    ])->assertRedirect();
    expect($client->refresh()->last_login_at?->toISOString())->toBe(now()->toISOString());
    $this->get(route('admin.users.index'))->assertForbidden();

    $this->actingAs($administrator)->get(route('admin.users.index'))->assertInertia(fn (Assert $page) => $page
        ->component('AdminUsers')->has('users', 2));
    $this->get(route('admin.users.show', $client))->assertInertia(fn (Assert $page) => $page
        ->where('account.lastLoginAt', now()->toISOString())
        ->missing('account.two_factor_secret'));
});

test('administrative resets require the administrators password and affect only the selected method and account', function () {
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $client = User::factory()->create();
    $client->forceFill([
        'two_factor_secret' => encrypt('secret'),
        'two_factor_recovery_codes' => encrypt('[]'),
        'two_factor_confirmed_at' => now(),
    ])->save();
    foreach ([$client, $professional] as $account) {
        DB::table('passkeys')->insert([
            'user_id' => $account->id,
            'name' => 'Test device',
            'credential_id' => 'test-credential-'.$account->id,
            'credential' => '{}',
        ]);
    }
    $route = route('admin.users.resetAuthentication', $client);

    $this->actingAs($professional)->patchJson($route, ['method' => 'two-factor', 'password' => 'password'])->assertForbidden();
    $this->actingAs($administrator)->patchJson($route, ['method' => 'two-factor', 'password' => 'incorrect'])
        ->assertUnprocessable()->assertJsonValidationErrors('password');
    expect($client->refresh()->two_factor_secret)->not->toBeNull();

    $this->patch($route, ['method' => 'two-factor', 'password' => 'password'])->assertRedirect(route('admin.users.show', $client));
    expect($client->refresh()->two_factor_secret)->toBeNull()
        ->and($client->two_factor_recovery_codes)->toBeNull()
        ->and($client->two_factor_confirmed_at)->toBeNull()
        ->and($client->passkeys()->count())->toBe(1);

    $this->patch($route, ['method' => 'passkeys', 'password' => 'password'])->assertRedirect(route('admin.users.show', $client));
    expect($client->passkeys()->count())->toBe(0)
        ->and($professional->passkeys()->count())->toBe(1);
    $this->patchJson(route('admin.users.resetAuthentication', $administrator), [
        'method' => 'passkeys',
        'password' => 'password',
    ])->assertForbidden();
});

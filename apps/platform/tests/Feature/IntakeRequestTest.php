<?php

use App\Enums\UserRole;
use App\Models\IntakeRequest;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

test('a visitor can request first contact without creating an account or a booking', function () {
    $this->get(route('intake.create'))->assertInertia(fn (Assert $page) => $page
        ->component('FirstContact')->where('received', false)->where('dataUseNoticeVersion', '1'));

    $reason = 'Me interesa conocer las modalidades de atención.';
    $this->post(route('intake.store'), [
        'name' => 'Persona ficticia',
        'email' => 'consulta@example.test',
        'whatsapp' => '098 765 4321',
        'reason' => $reason,
        'accepts_data_use' => true,
        'data_use_notice_version' => '1',
    ])->assertRedirect(route('intake.create'));

    $this->get(route('intake.create'))->assertInertia(fn (Assert $page) => $page
        ->where('received', true)->missing('requests'));

    $intake = IntakeRequest::query()->sole();
    expect($intake->whatsapp)->toBe('+593987654321')
        ->and($intake->reason)->toBe($reason)
        ->and($intake->data_use_accepted_at)->not->toBeNull()
        ->and($intake->data_use_notice_version)->toBe('1')
        ->and(DB::table('intake_requests')->value('reason'))->not->toContain($reason);
    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('appointments', 0);
});

test('only the assistant can read the submitted reasons in the intake inbox', function () {
    $intake = IntakeRequest::query()->create([
        'name' => 'Persona ficticia',
        'email' => 'consulta@example.test',
        'whatsapp' => '+593987654321',
        'reason' => 'Motivo ficticio',
    ]);
    $this->get(route('intake.index'))->assertRedirect(route('login'));

    foreach ([UserRole::Applicant, UserRole::Professional] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]))
            ->get(route('intake.index'))->assertForbidden();
    }

    $this->actingAs(User::factory()->create(['role' => UserRole::Assistant]))
        ->get(route('intake.index'))->assertInertia(fn (Assert $page) => $page
        ->component('IntakeRequests')
        ->missing('requests.data.0.reason'));

    $detail = route('intake.show', $intake);
    $this->get($detail)->assertOk()->assertHeader('Cache-Control', 'no-store, private')
        ->assertInertia(fn (Assert $page) => $page->component('IntakeRequestDetails')
            ->where('intake.reason', 'Motivo ficticio'));

    $url = route('intake.showReason', $intake);
    $this->getJson($url)->assertOk()->assertJsonPath('reason', 'Motivo ficticio');
    $this->actingAs(User::factory()->create(['role' => UserRole::Professional]))
        ->getJson($url)->assertForbidden();
    $this->get($detail)->assertForbidden();
});

test('first-contact submissions validate contact data and the reason', function () {
    $this->postJson(route('intake.store'), ['email' => 'invalid', 'whatsapp' => '+1'])
        ->assertUnprocessable()->assertJsonValidationErrors(['name', 'email', 'whatsapp', 'reason']);
    $this->assertDatabaseCount('intake_requests', 0);
});

test('existing clients can follow the booking link after authenticating', function () {
    $this->get(route('agenda.appointments'))->assertRedirect(route('login'));
    $client = User::factory()->create();
    $this->post(route('login.store'), ['email' => $client->email, 'password' => 'password'])
        ->assertRedirect(route('agenda.appointments'));
});

test('first contact requires an affirmative confirmation of the current data-use notice', function () {
    $details = [
        'name' => 'Persona ficticia',
        'email' => 'consulta@example.test',
        'whatsapp' => '+593987654321',
        'reason' => 'Motivo ficticio',
        'data_use_notice_version' => '1',
    ];

    $this->postJson(route('intake.store'), $details)
        ->assertUnprocessable()->assertJsonValidationErrors('accepts_data_use');
    $this->postJson(route('intake.store'), $details + ['accepts_data_use' => false])
        ->assertUnprocessable()->assertJsonValidationErrors('accepts_data_use');
    $this->postJson(route('intake.store'), array_replace($details, [
        'accepts_data_use' => true,
        'data_use_notice_version' => 'outdated',
    ]))->assertUnprocessable()->assertJsonValidationErrors('data_use_notice_version');

    $this->assertDatabaseCount('intake_requests', 0);
});

test('an enabled Turnstile check requires a valid token for this action and host', function () {
    config([
        'app.url' => 'https://platform.example.test',
        'services.turnstile.enabled' => true,
        'services.turnstile.site_key' => 'public-site-key',
        'services.turnstile.secret_key' => 'private-site-key',
    ]);
    $endpoint = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
    Http::fake([
        $endpoint => Http::sequence()
            ->push(['success' => false])
            ->push(['success' => true, 'action' => 'another_action', 'hostname' => 'platform.example.test'])
            ->push(['success' => true, 'action' => 'first_contact', 'hostname' => 'another.example.test'])
            ->push(['success' => true, 'action' => 'first_contact', 'hostname' => 'platform.example.test']),
    ]);
    $details = [
        'name' => 'Persona ficticia',
        'email' => 'consulta@example.test',
        'whatsapp' => '+593987654321',
        'reason' => 'Motivo ficticio',
        'accepts_data_use' => true,
        'data_use_notice_version' => '1',
    ];

    $this->postJson(route('intake.store'), $details)->assertUnprocessable()->assertJsonValidationErrors('turnstile_token');
    Http::assertNothingSent();

    foreach (['invalid', 'wrong-action', 'wrong-host'] as $token) {
        $this->postJson(route('intake.store'), $details + ['turnstile_token' => $token])
            ->assertUnprocessable()->assertJsonValidationErrors('turnstile_token');
    }
    $this->assertDatabaseCount('intake_requests', 0);

    $this->post(route('intake.store'), $details + ['turnstile_token' => 'valid'])->assertRedirect(route('intake.create'));
    $this->assertDatabaseCount('intake_requests', 1);
    Http::assertSent(fn (Request $request): bool => $request->url() === $endpoint
        && $request->data() === ['secret' => 'private-site-key', 'response' => 'valid']);
});

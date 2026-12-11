<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\AccountInvitation;
use Database\Seeders\AdministratorSeeder;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;

test('a first-contact request cannot assign itself an internal role', function () {
    $this->post(route('intake.store'), [
        'name' => 'Solicitante ficticio',
        'email' => 'solicitante@example.test',
        'whatsapp' => '+593987654321',
        'reason' => 'Quisiera conocer las opciones de atención.',
        'accepts_data_use' => true,
        'data_use_notice_version' => '1',
        'role' => UserRole::Assistant->value,
    ])->assertRedirect(route('intake.create'));

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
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
        [UserRole::Administrator, UserRole::Professional],
        [UserRole::Assistant, UserRole::Professional],
        [UserRole::Assistant, UserRole::Applicant],
    ];

    foreach ($assignments as [$creator, $target]) {
        $this->actingAs(User::factory()->create(['role' => $creator]));
        $email = $creator->value.'-'.$target->value.'@example.test';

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

test('an assistant can browse clients and professionals separately while other roles cannot', function () {
    $client = User::factory()->unverified()->create(['role' => UserRole::Applicant]);
    $professional = User::factory()->create(['role' => UserRole::Professional]);

    $this->actingAs(User::factory()->create(['role' => UserRole::Assistant]));
    $this->get(route('staff.clients'))->assertInertia(fn (AssertableInertia $page) => $page
        ->component('AccountDirectory')
        ->has('accounts.data', 1)
        ->where('accounts.data.0.id', $client->id)
        ->where('accounts.data.0.active', false)
        ->missing('accounts.data.0.role'));
    $this->get(route('staff.professionals'))->assertInertia(fn (AssertableInertia $page) => $page
        ->has('accounts.data', 1)
        ->where('accounts.data.0.id', $professional->id));

    $this->get(route('staff.showClient', $client))->assertInertia(fn (AssertableInertia $page) => $page
        ->component('AccountDetails')->where('account.id', $client->id)->missing('account.password'));
    $this->get(route('staff.showProfessional', $professional))->assertOk();
    $this->get(route('staff.showClient', $professional))->assertNotFound();

    $this->actingAs($professional)->get(route('staff.clients'))->assertForbidden();
    $this->get(route('staff.showProfessional', $professional))->assertForbidden();
    $this->get(route('staff.professionals'))->assertForbidden();
});

test('a directory fixes the creation role and receives the assistant back after invitation', function () {
    Notification::fake();
    $this->actingAs(User::factory()->create(['role' => UserRole::Assistant]));
    $context = ['directory' => UserRole::Professional->value];

    $this->get(route('staff.create', $context))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('allowedRoles', [UserRole::Professional->value]));

    $details = ['name' => 'Profesional ficticio', 'email' => 'profesional@example.test'];
    $this->postJson(route('staff.store', $context), $details + ['role' => UserRole::Applicant->value])
        ->assertUnprocessable()->assertJsonValidationErrors('role');
    $this->post(route('staff.store', $context), $details + ['role' => UserRole::Professional->value])
        ->assertRedirect(route('staff.professionals'));

    $professional = User::query()->where('email', $details['email'])->sole();
    Notification::assertSentTo($professional, AccountInvitation::class);
});

test('administrators can invite only assistants and professionals', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Administrator]));
    $this->get(route('staff.create'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('allowedRoles', ['assistant', 'professional']));

    foreach ([UserRole::Applicant, UserRole::Administrator] as $role) {
        $this->postJson(route('staff.store', ['directory' => 'applicant']), [
            'name' => 'Cuenta ficticia',
            'email' => 'denied@example.test',
            'role' => $role->value,
        ])->assertUnprocessable()->assertJsonValidationErrors('role');
    }

    $this->assertDatabaseMissing('users', ['email' => 'denied@example.test']);
});

test('only an assistant can update another patient identification from the directory', function () {
    $client = User::factory()->create(['role' => UserRole::Applicant]);
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $payload = ['name' => 'Paciente ficticio', 'identification' => [
        'identity_number' => '0123456789', 'birth_date' => '1993-01-03', 'sex' => 'Masculino',
    ]];
    $url = route('staff.updateClientIdentification', $client);

    $this->actingAs($professional)->putJson($url, $payload)->assertForbidden();
    $this->actingAs($assistant)->putJson(route('staff.updateClientIdentification', $professional), $payload)->assertNotFound();
    $this->put($url, $payload)->assertRedirect(route('staff.showClient', $client));
    $this->get(route('staff.showClient', $client))->assertHeader('Cache-Control', 'no-store, private')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('account.name', $payload['name'])
            ->where('identification.identity_number', '0123456789')
            ->where('identification.birth_date', '1993-01-03'));
});

test('an assistant can create and assign a patient from a professional profile', function () {
    Notification::fake();
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $context = ['directory' => 'applicant', 'professional_id' => $professional->id];
    $data = ['name' => 'Paciente ficticio', 'email' => 'assigned-patient@example.test', 'role' => 'applicant'];

    $this->actingAs($professional)->postJson(route('staff.store', $context), $data)->assertForbidden();
    $this->actingAs($assistant)->get(route('staff.create', $context))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('sourceProfessional.id', $professional->id)->where('allowedRoles', ['applicant']));
    $this->postJson(route('staff.store', [...$context, 'professional_id' => $assistant->id]), $data)->assertNotFound();
    $this->post(route('staff.store', $context), $data)->assertRedirect(route('staff.showProfessional', $professional));
    $this->assertDatabaseHas('users', [
        'email' => $data['email'], 'role' => 'applicant', 'assigned_professional_id' => $professional->id,
    ]);
});

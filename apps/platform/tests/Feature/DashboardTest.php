<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\IntakeRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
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

test('the professional panel scopes appointments to the Quito date and interviews needing a conclusion', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 01:30:00 UTC'));
    Notification::fake();
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $other = User::factory()->create(['role' => UserRole::Professional]);
    $client = User::factory()->create();
    $intake = IntakeRequest::query()->create([
        'name' => 'Persona ficticia',
        'email' => 'panel@example.test',
        'whatsapp' => '+593990000000',
        'reason' => 'Motivo privado ficticio',
        'data_use_accepted_at' => now(),
        'data_use_notice_version' => 'test',
    ]);
    $base = [
        'professional_id' => $professional->id,
        'client_id' => $client->id,
        'created_by' => $professional->id,
        'status' => Appointment::CONFIRMED,
    ];
    $today = Appointment::query()->create($base + [
        'starts_at' => '2026-12-03 02:00:00', 'ends_at' => '2026-12-03 03:00:00',
    ]);
    $upcoming = Appointment::query()->create($base + [
        'starts_at' => '2026-12-03 05:00:00', 'ends_at' => '2026-12-03 06:00:00',
    ]);
    $pastInterview = [
        'intake_request_id' => $intake->id, 'client_id' => null,
        'starts_at' => '2026-12-02 14:00:00', 'ends_at' => '2026-12-02 15:00:00',
    ];
    $toConclude = Appointment::query()->create(array_replace($base, $pastInterview));
    Appointment::query()->create(array_replace($base, $pastInterview))
        ->forceFill(['interview_outcome' => 'close', 'interview_note' => 'Nota clínica ficticia'])->save();
    Appointment::query()->create(array_replace($base, $pastInterview, ['professional_id' => $other->id]));
    Appointment::query()->create(array_replace($base, $pastInterview, [
        'starts_at' => '2026-12-03 06:00:00', 'ends_at' => '2026-12-03 07:00:00',
    ]));

    $this->actingAs($professional)->get(route('dashboard'))
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('clientDashboard', null)
            ->where('professionalDashboard.date', '2026-12-02')
            ->where('professionalDashboard.availabilityConfigured', false)
            ->has('professionalDashboard.today', 3)
            ->where('professionalDashboard.today.2.id', $today->id)
            ->has('professionalDashboard.upcoming', 2)
            ->where('professionalDashboard.upcoming.0.id', $upcoming->id)
            ->has('professionalDashboard.toConclude', 1)
            ->where('professionalDashboard.toConclude.0.id', $toConclude->id)
            ->missing('professionalDashboard.toConclude.0.interview_note')
            ->missing('professionalDashboard.toConclude.0.reason'));

    $this->get(route('agenda.internalAppointments'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('appointments', 5)
            ->where('appointments.0.is_initial_interview', true));
    $this->get(route('agenda.internalAppointments', ['date' => '2026-12-02']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('appointments', 3)
            ->where('listFilters.date', '2026-12-02')
            ->where('listFilters.professionalId', null));

    $professional->forceFill(['availability_schedule' => [
        'duration_minutes' => 60,
        'days' => array_fill(0, 7, [['start' => '09:00', 'end' => '12:00']]),
    ]])->save();
    $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('professionalDashboard.availabilityConfigured', true));
});

test('the assistant panel only lists actionable requests, active transfers and appointments for today', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-02 14:00:00 UTC'));
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $client = User::factory()->create();
    $requestData = [
        'name' => 'Solicitud ficticia', 'email' => 'intake@example.test', 'whatsapp' => '+593990000000',
        'reason' => 'Motivo privado de prueba', 'data_use_accepted_at' => now(), 'data_use_notice_version' => 'test',
    ];
    $pendingIntake = IntakeRequest::query()->create($requestData);
    IntakeRequest::query()->create($requestData)->forceFill(['discarded_at' => now(), 'discard_reason' => 'Descarte ficticio'])->save();
    $appointmentData = [
        'professional_id' => $professional->id, 'client_id' => $client->id, 'created_by' => $assistant->id,
        'starts_at' => '2026-12-02 16:00:00', 'ends_at' => '2026-12-02 17:00:00',
    ];
    $awaitingConfirmation = Appointment::query()->create($appointmentData + ['status' => Appointment::REGISTERED]);
    $expired = Appointment::query()->create($appointmentData + ['status' => Appointment::HELD, 'held_until' => '2026-12-02 13:00:00']);
    $receipt = ['submitted_by' => $assistant->id, 'bank' => 'Banco ficticio', 'paid_on' => '2026-12-02', 'voucher' => '123'];
    $awaitingConfirmation->transfer()->create($receipt);
    $expired->transfer()->create($receipt);

    $this->actingAs($assistant)->get(route('dashboard'))
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('assistantDashboard.pendingIntakes', 1)
            ->where('assistantDashboard.pendingIntakes.0.id', $pendingIntake->id)
            ->missing('assistantDashboard.pendingIntakes.0.reason')
            ->has('assistantDashboard.pendingPayments', 1)
            ->where('assistantDashboard.pendingPayments.0.id', $awaitingConfirmation->id)
            ->missing('assistantDashboard.pendingPayments.0.voucher')
            ->has('assistantDashboard.today', 1)
            ->where('assistantDashboard.today.0.professional_name', $professional->name));
    $this->actingAs($client)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('assistantDashboard', null));
});

test('only the administrator sees aggregate account and recent appointment statistics', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-02 12:00:00 UTC'));
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    User::factory()->unverified()->create(['role' => UserRole::Assistant]);
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $client = User::factory()->create(['role' => UserRole::Applicant]);

    $appointment = [
        'professional_id' => $professional->id,
        'client_id' => $client->id,
        'created_by' => $client->id,
        'starts_at' => '2026-12-05 14:00:00',
        'ends_at' => '2026-12-05 15:00:00',
    ];
    Appointment::query()->create($appointment + ['status' => Appointment::CONFIRMED]);
    $old = Appointment::query()->create($appointment + ['status' => Appointment::REGISTERED]);
    $old->forceFill(['created_at' => now()->subDays(31)])->save();

    $this->actingAs($administrator)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('administratorDashboard', [
            'assistants' => 1,
            'professionals' => 1,
            'clients' => 1,
            'pendingInvitations' => 1,
            'recentIntakes' => 0,
            'recentAppointments' => 1,
            'recentConfirmedAppointments' => 1,
        ]));

    $this->actingAs($professional)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('administratorDashboard', null));
});

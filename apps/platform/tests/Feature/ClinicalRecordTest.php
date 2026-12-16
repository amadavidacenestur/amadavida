<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\ClinicalNote;
use App\Models\ClinicalRecord;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('the assigned professional can save a private record and append a note to a finished session', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-05 16:00:00 UTC'));
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $other = User::factory()->create(['role' => UserRole::Professional]);
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $patient = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $unrelatedPatient = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $completed = Appointment::withoutEvents(fn () => Appointment::query()->create([
        'professional_id' => $professional->id,
        'client_id' => $patient->id,
        'created_by' => $professional->id,
        'status' => Appointment::CONFIRMED,
        'starts_at' => '2026-12-05 01:00:00',
        'ends_at' => '2026-12-05 02:00:00',
    ]));
    $record = route('clinicalRecords.show', $patient);
    $save = route('clinicalRecords.update', ['patient' => $patient, 'section' => 'history']);
    $identification = route('clinicalRecords.update', ['patient' => $patient, 'section' => 'identification']);
    $note = route('clinicalRecords.storeNote', $patient);

    $this->actingAs($patient)->get($record)->assertForbidden();
    $this->actingAs($assistant)->get($record)->assertForbidden();
    $this->actingAs($other)->get($record)->assertNotFound();
    $this->putJson($save, ['fields' => ['reason' => 'Ficticio']])->assertNotFound();

    $this->actingAs($professional)->get(route('clinicalRecords.index'))->assertInertia(fn (Assert $page) => $page->has('patients', 2)
        ->where('patients', fn ($rows) => collect($rows)->contains(fn ($row) => $row['id'] === $patient->id && $row['lastSession'] === '2026-12-04T20:00')));
    $this->get(route('agenda.showInternalAppointment', $completed))->assertInertia(fn (Assert $page) => $page
        ->has('clinical')->where('nextSessionClientId', $patient->id));
    $this->get(route('agenda.internalAppointments', ['request' => 1, 'client_id' => $patient->id]))->assertInertia(fn (Assert $page) => $page
        ->where('requesting', true)->where('clientId', $patient->id));
    $this->putJson($identification, ['fields' => ['age' => '34']])
        ->assertUnprocessable()->assertJsonValidationErrors('fields');
    $this->putJson($save, ['fields' => ['reason' => 'Motivo ficticio', 'age' => '34']])
        ->assertUnprocessable()->assertJsonValidationErrors('fields');
    $this->put($save, ['fields' => ['reason' => 'Motivo ficticio']])->assertRedirect($record);
    $this->put($identification, ['fields' => ['evaluation_date' => '2026-12-04']])->assertRedirect($record);
    expect(DB::table('clinical_records')->sole()->fields)->not->toContain('Motivo ficticio');

    $this->postJson(route('clinicalRecords.storeNote', $unrelatedPatient), [
        'appointment_id' => $completed->id, 'content' => 'Nota ficticia',
    ])->assertUnprocessable()->assertJsonValidationErrors('appointment_id');

    $this->post($note, ['appointment_id' => $completed->id, 'content' => 'Primera nota ficticia'])->assertRedirect($record);
    $this->post($note, ['session_date' => '2026-12-05', 'content' => 'Segunda nota ficticia'])->assertRedirect($record);

    $this->get($record)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertInertia(fn (Assert $page) => $page
        ->where('fields.reason', 'Motivo ficticio')
        ->where('fields.evaluation_date', '2026-12-04')
        ->has('notes', 2)->where('notes.1.date', '2026-12-04')
        ->where('notes.1.appointmentId', $completed->id)
        ->where('notes.1.author', $professional->name));
    expect(ClinicalRecord::query()->count())->toBe(1)
        ->and(ClinicalNote::query()->count())->toBe(2)
        ->and(DB::table('clinical_notes')->first()->content)->not->toContain('Primera nota ficticia');

    $patient->forceFill(['assigned_professional_id' => $other->id])->save();
    $this->get($record)->assertNotFound();
    $this->actingAs($other)->get($record)->assertOk();
});

test('the assigned professional can link a package to the plan of an assigned patient', function () {
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $other = User::factory()->create(['role' => UserRole::Professional]);
    $patient = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $route = route('clinicalRecords.storeCarePackage', $patient);
    $details = route('clinicalRecords.show', $patient);
    $data = ['sessions' => 4, 'price' => '65.10', 'validity_months' => 3];

    $this->actingAs($patient)->postJson($route, $data)->assertForbidden();
    $this->actingAs($other)->postJson($route, $data)->assertNotFound();
    $this->actingAs($professional)->postJson($route, ['sessions' => 0, 'price' => '1.002'])
        ->assertUnprocessable()->assertJsonValidationErrors(['sessions', 'price']);
    $this->post($route, $data)->assertRedirect($details);

    $this->assertDatabaseHas('care_packages', [
        'clinical_record_id' => ClinicalRecord::query()->where('patient_id', $patient->id)->sole()->id,
        'assigned_by' => $professional->id,
        'session_count' => 4,
        'price_cents' => 6510,
    ]);
    $this->get($details)->assertInertia(fn (Assert $page) => $page
        ->where('carePackages.0.sessions', 4)->where('carePackages.0.price', '65.10'));
});

test('the professional profile lists upcoming appointments and package payment status for the assigned patient', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-05 16:00:00 UTC'));
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $other = User::factory()->create(['role' => UserRole::Professional]);
    $patient = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $record = ClinicalRecord::query()->create(['patient_id' => $patient->id, 'fields' => []]);
    $packageDetails = ['assigned_by' => $professional->id, 'session_count' => 2, 'price_cents' => 5000];
    $paid = $record->carePackages()->create($packageDetails);
    $assigned = $record->carePackages()->create($packageDetails);
    $paid->payments()->create(['submitted_by' => $patient->id, 'amount_cents' => 5000])
        ->forceFill(['confirmed_at' => now()])->save();
    $assigned->payments()->create(['submitted_by' => $patient->id, 'amount_cents' => 5000]);
    $book = fn (string $day, User $provider, string $status = Appointment::CONFIRMED, ?int $packageId = null) => Appointment::withoutEvents(
        fn () => Appointment::query()->create([
            'professional_id' => $provider->id,
            'client_id' => $patient->id,
            'created_by' => $provider->id,
            'status' => $status,
            'care_package_id' => $packageId,
            'starts_at' => "2026-12-{$day} 17:00:00",
            'ends_at' => "2026-12-{$day} 18:00:00",
        ]),
    );

    $later = $book('09', $professional, Appointment::REGISTERED, $assigned->id);
    $next = $book('07', $professional, packageId: $paid->id);
    $book('06', $other);
    $cancelled = $book('08', $professional, Appointment::CANCELLED);
    $book('04', $professional);

    $profile = route('clinicalRecords.show', $patient);
    $this->actingAs($professional)->get($profile)->assertInertia(fn (Assert $page) => $page
        ->has('upcomingAppointments', 3)
        ->where('upcomingAppointments.0.id', $next->id)
        ->where('upcomingAppointments.0.startsAt', '2026-12-07T12:00')
        ->where('upcomingAppointments.0.packagePaid', true)
        ->where('upcomingAppointments.1.id', $cancelled->id)
        ->where('upcomingAppointments.1.status', Appointment::CANCELLED)
        ->where('upcomingAppointments.1.packagePaid', null)
        ->where('upcomingAppointments.2.id', $later->id)
        ->where('upcomingAppointments.2.status', Appointment::REGISTERED)
        ->where('upcomingAppointments.2.packagePaid', false));
    $this->get(route('agenda.showInternalAppointment', ['appointment' => $next, 'from' => 'patient-profile']))
        ->assertInertia(fn (Assert $page) => $page->where('backUrl', $profile));
});

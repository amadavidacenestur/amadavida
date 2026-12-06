<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\User;
use App\Notifications\AppointmentActivity;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 14:00:00', 'UTC'));
    $this->assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $this->professional = User::factory()->create(['role' => UserRole::Professional, 'availability_schedule' => [
        'duration_minutes' => 60,
        'days' => array_fill(0, 7, [['start' => '09:00', 'end' => '13:00']]),
    ]]);
    $this->client = User::factory()->create();
    $this->appointment = Appointment::query()->make([
        'professional_id' => $this->professional->id,
        'client_id' => $this->client->id,
        'created_by' => $this->assistant->id,
        'starts_at' => '2026-12-04 14:00:00',
        'ends_at' => '2026-12-04 15:00:00',
    ]);
    $this->appointment->markPaymentConfirmed($this->assistant, 'TEST-1');
    $this->appointment->save();
    $this->change = route('agenda.changeAppointment', $this->appointment);
    $this->expected = ['expected_start' => '2026-12-04T09:00'];
});

test('the client can cancel exactly 24 hours before and the assistant is alerted without losing the payment', function () {
    $this->actingAs($this->client);
    $this->get(route('agenda.showAppointment', $this->appointment))->assertInertia(fn (Assert $page) => $page
        ->where('paymentStatusForChange', 'verified'));
    $this->patchJson($this->change, $this->expected + ['action' => 'cancel'])
        ->assertUnprocessable()->assertJsonValidationErrors('reason');
    $this->patch($this->change, $this->expected + ['action' => 'cancel', 'reason' => 'No podré asistir'])->assertRedirect();

    expect($this->appointment->refresh()->status)->toBe(Appointment::CANCELLED)
        ->and($this->appointment->payment_reference)->toBe('TEST-1')
        ->and(Appointment::query()->blocking()->whereKey($this->appointment->id)->exists())->toBeFalse()
        ->and($this->assistant->notifications()->where('type', AppointmentActivity::CANCELLED)->exists())->toBeTrue();
    $this->assertDatabaseHas('appointment_changes', [
        'appointment_id' => $this->appointment->id, 'actor_id' => $this->client->id, 'action' => 'cancel',
    ]);
});

test('after the customer cutoff only authorized staff with a reason can change a future appointment', function () {
    $this->travel(1)->minutes();
    $data = $this->expected + ['action' => 'cancel'];
    $this->actingAs($this->client)->patchJson($this->change, $data + ['reason' => 'No podré asistir'])->assertUnprocessable()->assertJsonValidationErrors('action');
    $this->actingAs(User::factory()->create(['role' => UserRole::Professional]))->patchJson($this->change, $data)->assertNotFound();
    $this->actingAs($this->professional)->patchJson($this->change, $data)->assertUnprocessable()->assertJsonValidationErrors('reason');
    $this->patch($this->change, $data + ['reason' => 'Cambio coordinado'])->assertRedirect();
    expect(Crypt::decryptString(DB::table('appointment_changes')->sole()->reason))->toBe('Cambio coordinado');
});

test('rebooking respects the 48 hour minimum and rolls back when a slot is occupied', function () {
    $this->actingAs($this->client);
    $data = $this->expected + ['action' => 'reschedule', 'reason' => 'Cambio de disponibilidad'];
    $this->getJson(route('agenda.changeSlots', ['appointment' => $this->appointment, 'date' => '2026-12-04']))->assertExactJson([]);
    $this->getJson(route('agenda.changeSlots', ['appointment' => $this->appointment, 'date' => '2026-12-05']))->assertJsonFragment(['2026-12-05T09:00']);
    $this->patchJson($this->change, $data + ['starts_at' => '2026-12-04T10:00'])->assertUnprocessable()->assertJsonValidationErrors('starts_at');

    $other = $this->appointment->replicate(['payment_reference']);
    $other->forceFill(['starts_at' => '2026-12-05 15:00:00', 'ends_at' => '2026-12-05 16:00:00'])->save();
    $this->getJson(route('agenda.changeSlots', ['appointment' => $this->appointment, 'month' => '2026-12']))
        ->assertJsonPath('2026-12-05', 3)
        ->assertJsonMissingPath('2026-12-04');
    $this->patchJson($this->change, $data + ['starts_at' => '2026-12-05T10:00'])->assertUnprocessable()->assertJsonValidationErrors('starts_at');
    expect($this->appointment->fresh()->starts_at)->toBe('2026-12-04 14:00:00');
    $this->assertDatabaseCount('appointment_changes', 0);

    $target = $data + ['starts_at' => '2026-12-05T09:00'];
    $this->patchJson($this->change, array_replace($target, ['reason' => '  ']))
        ->assertUnprocessable()->assertJsonValidationErrors('reason');
    $this->patchJson(route('agenda.changeAppointment', ['appointment' => $this->appointment, 'validate_only' => 1]), $target)->assertNoContent();
    $this->assertDatabaseCount('appointment_changes', 0);
    $this->patch($this->change, $target)->assertRedirect();
    expect($this->appointment->refresh()->starts_at)->toBe('2026-12-05 14:00:00')
        ->and($this->appointment->payment_reference)->toBe('TEST-1')
        ->and($this->appointment->professional_id)->toBe($this->professional->id);
    $nameAtChange = $this->client->name;
    $this->client->update(['name' => 'Nombre actualizado']);
    $this->get(route('agenda.showAppointment', $this->appointment))->assertInertia(fn (Assert $page) => $page
        ->where('reschedulingHistory.0.actor', $nameAtChange)
        ->where('reschedulingHistory.0.role', 'applicant')
        ->where('reschedulingHistory.0.reason', 'Cambio de disponibilidad')
        ->where('reschedulingHistory.0.changedAt', '2026-12-03T09:00')
        ->where('reschedulingHistory.0.previousStart', '2026-12-04T09:00')
        ->where('reschedulingHistory.0.previousEnd', '2026-12-04T10:00')
        ->where('reschedulingHistory.0.newStart', '2026-12-05T09:00')
        ->where('reschedulingHistory.0.newEnd', '2026-12-05T10:00'));
    $this->patchJson($this->change, $data + ['starts_at' => '2026-12-05T11:00'])->assertUnprocessable()->assertJsonValidationErrors('action');
});

test('the assistant can move a pending appointment without extending the original payment deadline', function () {
    $this->appointment->forceFill([
        'status' => Appointment::REGISTERED,
        'held_until' => null,
        'payment_reference' => null,
        'payment_verified_at' => null,
    ])->save();
    $deadline = $this->appointment->paymentDeadline()?->toISOString();
    $data = $this->expected + ['action' => 'reschedule', 'starts_at' => '2026-12-05T10:00', 'reason' => 'Cambio de disponibilidad'];

    $this->actingAs($this->client)->patchJson($this->change, $data)
        ->assertUnprocessable()->assertJsonValidationErrors('action');
    $this->actingAs($this->assistant)->patch($this->change, $data)->assertRedirect();
    expect($this->appointment->refresh()->status)->toBe(Appointment::REGISTERED)
        ->and($this->appointment->paymentDeadline()?->toISOString())->toBe($deadline);

    $this->travel(12)->hours();
    $this->patchJson($this->change, array_replace($data, ['expected_start' => '2026-12-05T10:00']))
        ->assertUnprocessable()->assertJsonValidationErrors('action');
    expect(Appointment::query()->blocking()->whereKey($this->appointment->id)->exists())->toBeFalse();
});

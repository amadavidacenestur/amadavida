<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\CalendarBlock;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('a private calendar block removes overlapping slots until its owner deletes it', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-02 14:00:00 UTC'));
    $professional = User::factory()->create([
        'role' => UserRole::Professional,
        'availability_schedule' => [
            'duration_minutes' => 60,
            'days' => array_fill(0, 7, [['start' => '09:00', 'end' => '12:00']]),
        ],
    ]);
    $other = User::factory()->create(['role' => UserRole::Professional]);
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $client = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $input = ['date' => '2026-12-05', 'start' => '09:15', 'end' => '10:00', 'title' => 'Evento ficticio privado'];
    $index = route('agenda.calendarBlocks', ['month' => '2026-12']);
    $store = route('agenda.storeCalendarBlock');

    $this->actingAs($assistant)->getJson($index)->assertForbidden();
    $this->postJson($store, $input)->assertForbidden();
    $this->actingAs($professional)->postJson(route('agenda.storeCalendarBlock', ['validate_only' => 1]), $input)->assertNoContent();
    $this->assertDatabaseCount('calendar_blocks', 0);
    $this->post($store, $input)->assertRedirect(route('agenda.calendar'));
    $block = CalendarBlock::query()->sole();
    expect(DB::table('calendar_blocks')->value('title'))->not->toContain($input['title']);
    $this->getJson($index)->assertOk()->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonPath('0.title', $input['title'])
        ->assertJsonPath('0.starts_at', '2026-12-05T09:15');
    $this->postJson($store, $input)->assertUnprocessable()->assertJsonValidationErrors('start');

    $delete = route('agenda.destroyCalendarBlock', $block);
    $this->actingAs($other)->getJson($index)->assertExactJson([]);
    $this->deleteJson($delete)->assertNotFound();

    $booking = ['starts_at' => '2026-12-05T09:00', 'reason' => 'Caso ficticio'];
    $this->actingAs($client)->get(route('agenda.appointments', ['date' => '2026-12-05']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('availableDays.2026-12-05', 2)
            ->has('slots', 2)->where('slots.0.start', '2026-12-05T10:00')
            ->missing('blocks'));
    $this->postJson(route('agenda.storeAppointment'), $booking)->assertUnprocessable()->assertJsonValidationErrors('starts_at');
    $this->actingAs($assistant)->postJson(route('agenda.storeInternalAppointment'), $booking + [
        'professional_id' => $professional->id, 'client_id' => $client->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('starts_at');
    $this->actingAs($professional)->delete($delete)->assertRedirect(route('agenda.calendar'));
    $this->actingAs($client)->post(route('agenda.storeAppointment'), $booking)->assertRedirect();
    expect(Appointment::query()->count())->toBe(1);
    $this->actingAs($professional)->postJson($store, $input)->assertUnprocessable()->assertJsonValidationErrors('start');
});

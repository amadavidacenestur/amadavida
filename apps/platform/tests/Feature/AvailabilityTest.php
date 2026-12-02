<?php

use App\Enums\UserRole;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('a professional saves a weekly schedule with split days and a custom duration', function () {
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $days = array_fill(0, 7, []);
    $days[0] = [
        ['start' => '14:00', 'end' => '17:00'],
        ['start' => '09:00', 'end' => '12:00'],
    ];

    $this->actingAs($professional)->get(route('agenda.availability'))->assertInertia(fn (Assert $page) => $page
        ->component('Availability')
        ->where('schedule.duration_minutes', 60)
        ->where('schedule.days', array_fill(0, 7, [])));

    $this->putJson(route('agenda.updateAvailability', ['validate_only' => 1]), ['duration_minutes' => 55, 'days' => $days])
        ->assertNoContent();
    expect($professional->refresh()->availability_schedule)->toBeNull();

    $this->put(route('agenda.updateAvailability'), ['duration_minutes' => 55, 'days' => $days])
        ->assertRedirect(route('agenda.availability'));

    $days[0] = array_reverse($days[0]);
    $this->get(route('agenda.availability'))->assertInertia(fn (Assert $page) => $page
        ->where('schedule.duration_minutes', 55)->where('schedule.days', $days));

    $days[0] = [];
    $this->put(route('agenda.updateAvailability'), ['duration_minutes' => 55, 'days' => $days])->assertRedirect();
    expect($professional->refresh()->availability_schedule['days'])->toBe($days);
});

test('invalid overlapping or too short ranges are rejected without changing the schedule', function (array $ranges, string $error) {
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $days = array_fill(0, 7, []);
    $days[0] = $ranges;

    $this->actingAs($professional)
        ->putJson(route('agenda.updateAvailability'), ['duration_minutes' => 60, 'days' => $days])
        ->assertUnprocessable()->assertJsonValidationErrors($error);
    expect($professional->refresh()->availability_schedule)->toBeNull();
})->with([
    'reversed' => [[['start' => '10:00', 'end' => '09:00']], 'days.0.0.end'],
    'invalid time' => [[['start' => '09:00', 'end' => '25:00']], 'days.0.0.end'],
    'too short' => [[['start' => '09:00', 'end' => '09:59']], 'days.0.0.end'],
    'overlap' => [[['start' => '09:00', 'end' => '12:00'], ['start' => '11:00', 'end' => '14:00']], 'days.0.1.start'],
]);

test('availability updates affect only the authenticated professional', function () {
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $other = User::factory()->create(['role' => UserRole::Professional]);
    $days = array_fill(0, 7, []);
    $days[0] = [['start' => '09:00', 'end' => '10:00'], ['start' => '10:00', 'end' => '11:00']];

    $this->actingAs($professional)->put(route('agenda.updateAvailability'), [
        'professional_id' => $other->id,
        'duration_minutes' => 60,
        'days' => $days,
    ])->assertRedirect();
    expect($professional->refresh()->availability_schedule['days'])->toBe($days);
    expect($other->refresh()->availability_schedule)->toBeNull();

    $this->actingAs(User::factory()->create(['role' => UserRole::Assistant]))
        ->putJson(route('agenda.updateAvailability'), ['duration_minutes' => 60, 'days' => $days])
        ->assertForbidden();
});

test('a professional can save booking settings and date exceptions', function () {
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $settings = [
        'starts_on' => '2026-12-01',
        'ends_on' => '2027-01-31',
        'buffer_minutes' => 15,
        'daily_limit' => 4,
        'exceptions' => [
            ['date' => '2026-12-24', 'ranges' => [['start' => '09:00', 'end' => '11:00']]],
            ['date' => '2026-12-25', 'ranges' => []],
        ],
    ];
    $payload = ['duration_minutes' => 50, 'days' => array_fill(0, 7, []), 'settings' => $settings];

    $this->actingAs($professional)->put(route('agenda.updateAvailability'), $payload)->assertRedirect();

    $this->get(route('agenda.availability'))->assertInertia(fn (Assert $page) => $page
        ->where('schedule.settings', $settings));

    $payload['settings']['ends_on'] = '2026-11-30';
    $this->putJson(route('agenda.updateAvailability'), $payload)
        ->assertUnprocessable()->assertJsonValidationErrors('settings.ends_on');

    $payload['settings'] = $settings;
    $payload['settings']['exceptions'][1]['date'] = '2026-12-24';
    $this->putJson(route('agenda.updateAvailability'), $payload)
        ->assertUnprocessable()->assertJsonValidationErrors('settings.exceptions.1.date');

    $payload['settings'] = $settings;
    $payload['settings']['exceptions'][0]['ranges'][0]['end'] = '09:20';
    $this->putJson(route('agenda.updateAvailability'), $payload)
        ->assertUnprocessable()->assertJsonValidationErrors('settings.exceptions.0.ranges.0.end');

    expect($professional->refresh()->availability_schedule['settings'])->toEqual($settings);
});

test('the professional calendar opens separately from its availability settings', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Professional]))
        ->get(route('agenda.calendar'))
        ->assertInertia(fn (Assert $page) => $page->component('Availability')->where('configuring', false));

    $this->get(route('agenda.availability'))
        ->assertInertia(fn (Assert $page) => $page->component('Availability')->where('configuring', true));

    $this->actingAs(User::factory()->create(['role' => UserRole::Assistant]))
        ->get(route('agenda.calendar'))->assertForbidden();
});

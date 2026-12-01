<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AvailabilityController extends Controller
{
    private const array DEFAULT_SETTINGS = [
        'starts_on' => null,
        'ends_on' => null,
        'maximum_days' => null,
        'buffer_minutes' => null,
        'daily_limit' => null,
        'exceptions' => [],
    ];

    public function calendar(Request $request): Response
    {
        return $this->renderSchedule($request, configuring: false);
    }

    public function index(Request $request): Response
    {
        return $this->renderSchedule($request, configuring: true);
    }

    private function renderSchedule(Request $request, bool $configuring): Response
    {
        $professional = $request->user();
        abort_unless($professional instanceof User, 403);

        $schedule = $professional->availability_schedule ?? [
            'duration_minutes' => 60,
            'days' => array_fill(0, 7, []),
        ];
        $schedule['settings'] = $schedule['settings'] ?? self::DEFAULT_SETTINGS;

        return Inertia::render('Availability', [
            'schedule' => $schedule,
            'configuring' => $configuring,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $professional = $request->user();
        abort_unless($professional instanceof User, 403);

        $data = $request->validate([
            'duration_minutes' => ['required', 'integer', 'between:1,1439'],
            'days' => ['required', 'array', 'list', 'size:7'],
            'days.*' => ['present', 'array', 'list'],
            'days.*.*' => ['required', 'array:start,end'],
            'days.*.*.start' => ['required', 'date_format:H:i'],
            'days.*.*.end' => ['required', 'date_format:H:i'],
            'settings' => ['sometimes', 'required', 'array:starts_on,ends_on,maximum_days,buffer_minutes,daily_limit,exceptions'],
            'settings.starts_on' => ['nullable', 'required_with:settings.ends_on', 'date_format:Y-m-d'],
            'settings.ends_on' => ['nullable', 'required_with:settings.starts_on', 'date_format:Y-m-d', 'after_or_equal:settings.starts_on'],
            'settings.maximum_days' => ['nullable', 'integer', 'min:3'],
            'settings.buffer_minutes' => ['nullable', 'integer', 'between:1,1439'],
            'settings.daily_limit' => ['nullable', 'integer', 'min:1'],
            'settings.exceptions' => ['sometimes', 'array', 'list'],
            'settings.exceptions.*' => ['required', 'array:date,ranges'],
            'settings.exceptions.*.date' => ['required', 'date_format:Y-m-d', 'distinct'],
            'settings.exceptions.*.ranges' => ['present', 'array', 'list'],
            'settings.exceptions.*.ranges.*' => ['required', 'array:start,end'],
            'settings.exceptions.*.ranges.*.start' => ['required', 'date_format:H:i'],
            'settings.exceptions.*.ranges.*.end' => ['required', 'date_format:H:i'],
        ], [
            'settings.starts_on.*' => 'Indica una fecha de inicio válida.',
            'settings.ends_on.*' => 'Indica una fecha de fin igual o posterior al inicio.',
            'settings.maximum_days.*' => 'El máximo debe ser de al menos 3 días para respetar las 48 horas de anticipación.',
            'settings.buffer_minutes.*' => 'Introduce una pausa válida en minutos.',
            'settings.daily_limit.*' => 'Introduce un límite diario de al menos una reserva.',
            'settings.exceptions.*.date.distinct' => 'Esta fecha ya tiene una excepción.',
            'settings.exceptions.*.date.*' => 'Indica una fecha válida.',
            'settings.exceptions.*.ranges.*.start.*' => 'Indica una hora de inicio válida.',
            'settings.exceptions.*.ranges.*.end.*' => 'Indica una hora de fin válida.',
            'duration_minutes.*' => 'Introduce una duración de 1 a 1439 minutos.',
            'days.*' => 'Completa la disponibilidad de los siete días.',
            'days.*.*.start.*' => 'Indica una hora de inicio válida.',
            'days.*.*.end.*' => 'Indica una hora de fin válida.',
        ]);

        $duration = (int) $data['duration_minutes'];
        $days = $data['days'];
        ksort($days);

        foreach ($days as $dayIndex => $ranges) {
            $days[$dayIndex] = $this->normalizeRanges($ranges, $duration, "days.$dayIndex");
        }

        $settings = $data['settings'] ?? $professional->availability_schedule['settings'] ?? [];
        $exceptions = [];
        foreach ($settings['exceptions'] ?? [] as $index => $exception) {
            $exceptions[] = [
                'date' => $exception['date'],
                'ranges' => $this->normalizeRanges($exception['ranges'], $duration, "settings.exceptions.$index.ranges"),
            ];
        }
        usort($exceptions, fn (array $first, array $second): int => $first['date'] <=> $second['date']);

        $professional->availability_schedule = [
            'duration_minutes' => $duration,
            'days' => array_values($days),
            'settings' => [
                'starts_on' => $settings['starts_on'] ?? null,
                'ends_on' => $settings['ends_on'] ?? null,
                'maximum_days' => isset($settings['maximum_days']) ? (int) $settings['maximum_days'] : null,
                'buffer_minutes' => isset($settings['buffer_minutes']) ? (int) $settings['buffer_minutes'] : null,
                'daily_limit' => isset($settings['daily_limit']) ? (int) $settings['daily_limit'] : null,
                'exceptions' => $exceptions,
            ],
        ];
        $professional->saveOrFail();

        return to_route('agenda.availability');
    }

    /**
     * @param  list<array{start: string, end: string}>  $ranges
     * @return list<array{start: string, end: string}>
     */
    private function normalizeRanges(array $ranges, int $duration, string $prefix): array
    {
        uasort($ranges, fn (array $first, array $second): int => $first['start'] <=> $second['start']);
        $previousEnd = '';
        foreach ($ranges as $rangeIndex => $range) {
            $field = "$prefix.$rangeIndex";
            if ($range['end'] <= $range['start']) {
                throw ValidationException::withMessages(["$field.end" => 'El fin debe ser posterior al inicio.']);
            }

            if ($range['start'] < $previousEnd) {
                throw ValidationException::withMessages(["$field.start" => 'Esta franja se cruza con otra del mismo día.']);
            }

            $rangeMinutes = $this->minutesAfterMidnight($range['end']) - $this->minutesAfterMidnight($range['start']);
            if ($rangeMinutes < $duration) {
                throw ValidationException::withMessages(["$field.end" => 'La franja debe tener espacio para una sesión completa.']);
            }

            $previousEnd = $range['end'];
        }

        return array_values($ranges);
    }

    private function minutesAfterMidnight(string $time): int
    {
        [$hours, $minutes] = explode(':', $time);

        return (int) $hours * 60 + (int) $minutes;
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\CalendarBlock;
use App\Models\User;
use App\Services\AppointmentAvailability;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class CalendarBlockController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $professional = $this->professional($request);
        $data = $request->validate(['month' => ['required', 'date_format:Y-m']]);
        $start = CarbonImmutable::parse($data['month'].'-01', AppointmentAvailability::TIMEZONE);
        $format = fn (string $timestamp): string => CarbonImmutable::parse($timestamp, 'UTC')
            ->setTimezone(AppointmentAvailability::TIMEZONE)->format(AppointmentAvailability::LOCAL_FORMAT);

        $blocks = CalendarBlock::query()->where('professional_id', $professional->id)
            ->overlapping($start->utc(), $start->addMonth()->utc())->orderBy('starts_at')->get()
            ->map(fn (CalendarBlock $block): array => [
                'id' => $block->id,
                'title' => $block->title,
                'starts_at' => $format($block->starts_at),
                'ends_at' => $format($block->ends_at),
            ]);

        return response()->json($blocks, headers: ['Cache-Control' => 'private, no-store']);
    }

    public function store(Request $request, AppointmentAvailability $availability): HttpResponse
    {
        $professional = $this->professional($request);
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:120'],
            'date' => ['required', 'date_format:Y-m-d'],
            'start' => ['required', 'date_format:H:i'],
            'end' => ['required', 'date_format:H:i', 'after:start'],
        ], [
            'title.max' => 'El título debe tener hasta 120 caracteres.',
            'date.*' => 'Selecciona un día válido.',
            'start.*' => 'Selecciona una hora de inicio.',
            'end.*' => 'Selecciona una hora de fin posterior al inicio.',
        ]);

        $start = CarbonImmutable::parse($data['date'].' '.$data['start'], AppointmentAvailability::TIMEZONE)->utc();
        $end = CarbonImmutable::parse($data['date'].' '.$data['end'], AppointmentAvailability::TIMEZONE)->utc();
        $validateOnly = $request->boolean('validate_only');
        DB::transaction(function () use ($professional, $start, $end, $data, $availability, $validateOnly): void {
            User::query()->whereKey($professional->id)->lockForUpdate()->firstOrFail();

            if ($availability->overlaps($professional->id, null, $start, $end)) {
                throw ValidationException::withMessages(['start' => 'La franja se cruza con una cita o un bloqueo existente.']);
            }

            if ($validateOnly) {
                return;
            }

            CalendarBlock::query()->create([
                'professional_id' => $professional->id,
                'title' => $data['title'] ?? 'Bloqueo personal',
                'starts_at' => $start,
                'ends_at' => $end,
            ]);
        }, 3);

        if ($validateOnly) {
            return response()->noContent();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Horario bloqueado.']);

        return to_route('agenda.calendar');
    }

    public function destroy(Request $request, CalendarBlock $calendarBlock): RedirectResponse
    {
        $professional = $this->professional($request);
        abort_unless($calendarBlock->professional_id === $professional->id, 404);

        DB::transaction(function () use ($professional, $calendarBlock): void {
            User::query()->whereKey($professional->id)->lockForUpdate()->firstOrFail();
            $calendarBlock->delete();
        }, 3);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Bloqueo eliminado.']);

        return to_route('agenda.calendar');
    }

    private function professional(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->role === UserRole::Professional, 403);

        return $user;
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\CarePackage;
use App\Models\IntakeRequest;
use App\Models\User;
use App\Notifications\AppointmentActivity;
use App\Services\AppointmentAvailability;
use App\Services\PlatformNotices;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class AppointmentChangeController extends Controller
{
    public const int CHANGE_NOTICE_HOURS = 24;

    public function slots(Request $request, Appointment $appointment, AppointmentAvailability $availability): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $this->authorizeChange($user, $appointment);
        $this->checkWindow($appointment, $user, true);

        $data = $request->validate([
            'date' => ['required_without:month', 'date_format:Y-m-d'],
            'month' => ['required_without:date', 'date_format:Y-m'],
        ]);
        $professional = User::query()->findOrFail($appointment->professional_id);
        if (isset($data['month'])) {
            $month = CarbonImmutable::parse($data['month'].'-01', AppointmentAvailability::TIMEZONE)->startOfDay();

            return response()->json((object) $availability->monthDays($professional, $month, $user->role === UserRole::Applicant, $appointment, $this->sameDayMinimum($user)))
                ->header('Cache-Control', 'private, no-store');
        }
        $date = CarbonImmutable::parse($data['date'], AppointmentAvailability::TIMEZONE)->startOfDay();
        $slots = [];

        foreach ($availability->slots($professional, $date, publicBooking: $user->role === UserRole::Applicant, exceptAppointment: $appointment->id) as $slot) {
            if ($this->isAvailable($availability, $appointment, $slot['start'], $slot['end'], $user)) {
                $slots[] = $slot['start']->setTimezone(AppointmentAvailability::TIMEZONE)->format(AppointmentAvailability::LOCAL_FORMAT);
            }
        }

        return response()->json($slots)->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request, Appointment $appointment, AppointmentAvailability $availability): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $this->authorizeChange($user, $appointment);
        $data = $request->validate([
            'action' => ['required', Rule::in(['cancel', 'reschedule'])],
            'expected_start' => ['required', 'date_format:'.AppointmentAvailability::LOCAL_FORMAT],
            'starts_at' => ['required_if:action,reschedule', 'nullable', 'date_format:'.AppointmentAvailability::LOCAL_FORMAT],
            'reason' => ['required', 'string', 'max:500'],
        ], ['starts_at.required_if' => 'Selecciona un horario.', 'reason.required' => 'Indica el motivo del cambio.', 'reason.max' => 'El motivo admite hasta 500 caracteres.']);

        $validateOnly = $request->boolean('validate_only');
        $reschedule = $data['action'] === 'reschedule';
        DB::transaction(function () use ($appointment, $availability, $data, $reschedule, $user, $validateOnly): void {
            if ($appointment->intake_request_id !== null) {
                IntakeRequest::query()->whereKey($appointment->intake_request_id)->lockForUpdate()->firstOrFail();
            }
            $accounts = User::query()->whereKey(array_values(array_filter([$appointment->professional_id, $appointment->client_id])))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $current = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);
            $this->authorizeChange($user, $current);
            $this->checkWindow($current, $user, $reschedule);
            $previous = CarbonImmutable::parse($current->starts_at, 'UTC');
            if ($previous->setTimezone(AppointmentAvailability::TIMEZONE)->format(AppointmentAvailability::LOCAL_FORMAT) !== $data['expected_start']) {
                throw ValidationException::withMessages(['action' => 'El horario cambió. Actualiza el detalle antes de continuar.']);
            }
            $reason = $data['reason'];

            $start = $end = null;
            if ($reschedule) {
                if ($current->care_package_id !== null && ! CarePackage::query()->withinValidity()->whereKey($current->care_package_id)->exists()) {
                    throw ValidationException::withMessages(['starts_at' => 'El paquete de esta cita ya venció.']);
                }

                $requested = CarbonImmutable::parse($data['starts_at'], AppointmentAvailability::TIMEZONE);
                $professional = $accounts->get($current->professional_id);
                abort_unless($professional instanceof User, 404);
                foreach ($availability->slots($professional, $requested->startOfDay(), publicBooking: $user->role === UserRole::Applicant, exceptAppointment: $current->id) as $slot) {
                    if ($slot['start']->eq($requested) && $this->isAvailable($availability, $current, $slot['start'], $slot['end'], $user)) {
                        ['start' => $start, 'end' => $end] = $slot;
                        break;
                    }
                }
                if ($start === null) {
                    throw ValidationException::withMessages(['starts_at' => 'El horario ya no está disponible o no cumple la anticipación requerida.']);
                }
            }

            if ($validateOnly) {
                return;
            }

            DB::table('appointment_changes')->insert([
                'appointment_id' => $current->id,
                'actor_id' => $user->id,
                'actor_name' => $user->name,
                'actor_role' => $user->role->value,
                'action' => $data['action'],
                'previous_start' => $current->starts_at,
                'previous_end' => $current->ends_at,
                'new_start' => $start,
                'new_end' => $end,
                'reason' => Crypt::encryptString($reason),
                'created_at' => now(),
            ]);

            $current->update($reschedule
                ? ['starts_at' => $start, 'ends_at' => $end]
                : ['status' => Appointment::CANCELLED]);
            PlatformNotices::appointment(
                $current,
                $reschedule ? AppointmentActivity::RESCHEDULED : AppointmentActivity::CANCELLED,
                $reschedule ? $previous : null,
            );
        }, 3);

        if ($validateOnly) {
            return response()->noContent();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $reschedule ? 'Cita reprogramada.' : 'Cita cancelada. El horario quedó libre.']);

        return back();
    }

    private function authorizeChange(User $user, Appointment $appointment): void
    {
        abort_unless(match ($user->role) {
            UserRole::Applicant => $appointment->client_id === $user->id,
            UserRole::Professional => $appointment->professional_id === $user->id,
            UserRole::Assistant => true,
            default => false,
        }, 404);
    }

    private function checkWindow(Appointment $appointment, User $user, bool $reschedule): void
    {
        if ($appointment->attendance !== null) {
            throw ValidationException::withMessages(['action' => 'La sesión del paquete ya terminó.']);
        }

        $start = CarbonImmutable::parse($appointment->starts_at, 'UTC');
        if ($user->role === UserRole::Assistant && $reschedule) {
            if ($appointment->hasActivePaymentWindow()
                || (in_array($appointment->status, Appointment::SCHEDULED_STATUSES, true) && $appointment->interview_outcome === null)) {
                return;
            }

            throw ValidationException::withMessages(['action' => 'Esta cita está vencida, cancelada o ya tiene una conclusión registrada.']);
        }

        if (! in_array($appointment->status, Appointment::SCHEDULED_STATUSES, true) || $start->lte(now())) {
            throw ValidationException::withMessages(['action' => 'Solo puedes cambiar una cita agendada que aún no ha comenzado.']);
        }
        if ($user->role === UserRole::Applicant && $start->lt(now()->addHours(self::CHANGE_NOTICE_HOURS))) {
            throw ValidationException::withMessages(['action' => 'La cita está fuera del plazo de 24 horas. Contacta a Amada Vida.']);
        }
    }

    private function sameDayMinimum(User $user): ?CarbonImmutable
    {
        return $user->role === UserRole::Assistant ? CarbonImmutable::now('UTC') : null;
    }

    private function isAvailable(AppointmentAvailability $availability, Appointment $appointment, CarbonImmutable $start, CarbonImmutable $end, User $user): bool
    {
        return $start->gte($this->sameDayMinimum($user) ?? now()->addHours(AppointmentAvailability::BOOKING_NOTICE_HOURS))
            && $start->ne(CarbonImmutable::parse($appointment->starts_at, 'UTC'))
            && ! $availability->overlaps($appointment->professional_id, $appointment->client_id, $start, $end, $appointment->id);
    }
}

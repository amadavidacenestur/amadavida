<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\CarePackage;
use App\Models\ClinicalNote;
use App\Models\ClinicalRecord;
use App\Models\User;
use App\Services\AppointmentAvailability;
use App\Services\PayPalApi;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AppointmentAttendanceController extends Controller
{
    public static function canRecord(User $user, Appointment $appointment): bool
    {
        return $user->role === UserRole::Professional && $user->id === $appointment->professional_id
            && $appointment->client_id !== null && $appointment->intake_request_id === null
            && in_array($appointment->status, Appointment::SCHEDULED_STATUSES, true)
            && ($appointment->attendance === null || ($appointment->attendance === Appointment::ATTENDED
                && ! self::hasEvolution($appointment)))
            && $appointment->ends_at <= now('UTC')->toDateTimeString()
            && ($appointment->care_package_id === null || ! CarePackage::query()
                ->whereKey($appointment->care_package_id)->where('expires_at', '<=', $appointment->starts_at)->exists());
    }

    public static function hasEvolution(Appointment $appointment): bool
    {
        return ClinicalNote::query()->where('appointment_id', $appointment->id)->exists();
    }

    public function update(Request $request, Appointment $appointment): RedirectResponse
    {
        abort_unless(self::canRecord($request->user(), $appointment), 404);
        $data = $request->validate([
            'content' => ['nullable', 'string', 'max:12000'],
            'attendance' => ['required', Rule::in([Appointment::ATTENDED, Appointment::NOT_ATTENDED])],
        ]);

        DB::transaction(function () use ($appointment, $request, $data): void {
            User::query()->whereKey($appointment->client_id)->lockForUpdate()->firstOrFail();
            $current = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);
            abort_unless(self::canRecord($request->user(), $current), 404);

            $this->recordOutcome($request->user(), $current, $data['attendance'], $data['content'] ?? null);
        }, 3);

        Inertia::flash('toast', ['type' => 'success', 'message' => $data['attendance'] === Appointment::ATTENDED
            ? 'Sesión realizada y evolución registrada.' : 'Sesión registrada como no realizada.']);

        return back();
    }

    public function recordOutcome(User $actor, Appointment $current, string $attendance, ?string $content): void
    {
        abort_unless(self::canRecord($actor, $current), 404);
        $existingNote = self::hasEvolution($current);
        if ($attendance === Appointment::NOT_ATTENDED && ($existingNote || $current->attendance !== null)) {
            throw ValidationException::withMessages(['attendance' => 'Esta cita ya tiene una atención registrada.']);
        }

        if ($attendance === Appointment::ATTENDED && ! $existingNote) {
            if (! filled($content)) {
                throw ValidationException::withMessages(['content' => 'Escribe la nota de evolución de la sesión.']);
            }

            $record = ClinicalRecord::query()->firstOrCreate(['patient_id' => $current->client_id], ['fields' => []]);
            $record->notes()->create([
                'author_id' => $actor->id,
                'author_name' => $actor->name,
                'appointment_id' => $current->id,
                'session_date' => CarbonImmutable::parse($current->starts_at, 'UTC')->setTimezone(AppointmentAvailability::TIMEZONE)->toDateString(),
                'content' => $content,
            ]);
        }

        if ($current->attendance !== null) {
            return;
        }
        if ($attendance === Appointment::ATTENDED && $current->care_package_id !== null) {
            $package = CarePackage::query()->lockForUpdate()->findOrFail($current->care_package_id);
            if ($package->discount_confirmed === null) {
                $confirmed = $package->payments()->whereNotNull('confirmed_at')->whereNull('cancelled_at')->sum('amount_cents');
                $discount = $confirmed * 2 >= $package->price_cents;
                $rate = PayPalApi::amount(config('appointments.session_price_usd'));
                if (! $discount && $rate === null) {
                    throw ValidationException::withMessages(['attendance' => 'Configura una tarifa individual antes de registrar la atención.']);
                }
                $package->forceFill([
                    'discount_confirmed' => $discount,
                    'individual_rate_cents' => $discount ? null : (int) str_replace('.', '', $rate),
                ])->save();
            }
        }

        $current->forceFill([
            'attendance' => $attendance,
            'attendance_recorded_by' => $actor->id,
            'attendance_recorded_at' => now(),
        ])->save();
    }
}

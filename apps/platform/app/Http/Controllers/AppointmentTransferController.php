<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\User;
use App\Notifications\AppointmentActivity;
use App\Services\AppointmentTransfers;
use App\Services\PlatformNotices;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AppointmentTransferController extends Controller
{
    public function store(Request $request, Appointment $appointment, AppointmentTransfers $transfers): RedirectResponse
    {
        $user = $this->authorizeAccess($request, $appointment);

        $request->validate(['confirm_payment' => ['sometimes', 'boolean']]);
        $confirmPayment = $request->boolean('confirm_payment');
        abort_if($confirmPayment && $user->role !== UserRole::Assistant, 403);

        $details = $transfers->validate($request, receiptRequired: true);

        $transfers->save($request, function (?string $path) use ($appointment, $user, $details, $confirmPayment): void {
            // Payment confirmation also locks the professional before updating the appointment.
            User::query()->whereKey($appointment->professional_id)->lockForUpdate()->firstOrFail();
            $pending = Appointment::query()->whereKey($appointment->id)->blocking()
                ->whereIn('status', [Appointment::HELD, Appointment::REGISTERED])->first();

            if ($pending === null) {
                throw ValidationException::withMessages(['receipt' => 'La cita venció o ya no tiene un pago pendiente.']);
            }

            if ($pending->hasPayPalPaymentInProgress()) {
                throw ValidationException::withMessages(['receipt' => 'Hay un pago de PayPal en curso. Consulta su estado antes de registrar otra forma de pago.']);
            }

            if ($pending->transfer()->exists()) {
                throw ValidationException::withMessages(['receipt' => 'Esta cita ya tiene un comprobante registrado.']);
            }

            $pending->transfer()->create([
                'submitted_by' => $user->id,
                ...$details,
                'receipt_path' => $path,
            ]);

            if ($user->role === UserRole::Applicant) {
                PlatformNotices::assistants(new AppointmentActivity(AppointmentActivity::TRANSFER_RECEIVED, $pending->id));
            }

            if ($confirmPayment) {
                $pending->markPaymentConfirmed($user, $details['voucher']);
                $pending->save();
            }
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $confirmPayment
                ? 'Pago confirmado. La cita quedó agendada.'
                : 'Comprobante registrado. El pago está pendiente de confirmación.',
        ]);

        if ($request->query('from') === 'appointment-list') {
            return back();
        }

        if ($user->role === UserRole::Assistant && $appointment->intake_request_id !== null) {
            $intakeRedirect = match ($request->query('from')) {
                'intake-list' => to_route('intake.index'),
                'intake-details' => to_route('intake.show', $appointment->intake_request_id),
                default => null,
            };
            if ($intakeRedirect !== null) {
                return $intakeRedirect;
            }
        }

        $route = $user->role === UserRole::Applicant ? 'agenda.showAppointment' : 'agenda.showInternalAppointment';

        return to_route($route, ['appointment' => $appointment, ...($request->query('from') === 'payments' ? ['from' => 'payments'] : [])]);
    }

    public function details(Request $request, Appointment $appointment): JsonResponse
    {
        $user = $this->authorizeAccess($request, $appointment);
        abort_unless($user->role === UserRole::Assistant, 403);

        $transfer = $appointment->transfer()->firstOrFail();

        return response()->json([
            'bank' => $transfer->bank,
            'paid_on' => $transfer->paid_on,
            'voucher' => $transfer->voucher,
        ], headers: ['Cache-Control' => 'private, no-store']);
    }

    public function preview(Request $request, Appointment $appointment): StreamedResponse
    {
        $this->authorizeAccess($request, $appointment);
        $transfer = $appointment->transfer()->firstOrFail();
        $disk = Storage::disk('local');
        abort_unless($transfer->receipt_path && $disk->exists($transfer->receipt_path), 404);

        return $disk->response($transfer->receipt_path, 'comprobante.'.pathinfo($transfer->receipt_path, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
        ]);
    }

    private function authorizeAccess(Request $request, Appointment $appointment): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        abort_unless(
            $user->role === UserRole::Assistant ||
            ($user->role === UserRole::Applicant && $user->id === $appointment->client_id),
            404,
        );

        return $user;
    }
}

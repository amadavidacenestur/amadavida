<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\CarePackage;
use App\Models\CarePackagePayment;
use App\Services\AppointmentTransfers;
use App\Services\CarePackagePayPal;
use App\Services\PayPalApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

class CarePackagePaymentController extends Controller
{
    public function store(Request $request, CarePackage $carePackage, AppointmentTransfers $uploads): RedirectResponse
    {
        $this->authorizePackage($request, $carePackage);
        $details = $uploads->validate($request, receiptRequired: true);
        $validated = $request->validate(['amount' => ['required', 'string', 'regex:/^[0-9]{1,7}(?:\.[0-9]{1,2})?$/D']]);
        [$whole, $fraction] = array_pad(explode('.', $validated['amount'], 2), 2, '');
        $amount = (int) $whole * 100 + (int) str_pad($fraction, 2, '0');

        $uploads->save($request, function (?string $path) use ($request, $carePackage, $details, $amount): void {
            abort_if($path === null, 422);
            $locked = CarePackage::query()->lockForUpdate()->findOrFail($carePackage->id);
            $this->authorizePackage($request, $locked);
            if ($locked->payments()->where($details)->exists()) {
                throw ValidationException::withMessages(['voucher' => 'Ese comprobante ya está registrado para el paquete.']);
            }
            if ($amount < 1 || $amount > $locked->payableLimitCents() - $locked->payments()->whereNull('cancelled_at')->sum('amount_cents')) {
                throw ValidationException::withMessages(['amount' => 'El abono debe ser mayor a cero y no superar el saldo disponible.']);
            }

            $locked->payments()->create([
                ...$details,
                'amount_cents' => $amount,
                'receipt_path' => $path,
                'submitted_by' => $request->user()->id,
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Abono registrado y pendiente de confirmación.']);

        return back();
    }

    public function confirm(Request $request, CarePackage $carePackage, CarePackagePayment $payment): RedirectResponse
    {
        abort_unless($request->user()->role === UserRole::Assistant, 403);
        DB::transaction(function () use ($request, $carePackage, $payment): void {
            $locked = CarePackage::query()->lockForUpdate()->findOrFail($carePackage->id);
            $entry = $locked->payments()->where('method', 'transfer')->findOrFail($payment->id);
            if ($entry->confirmed_at === null) {
                $entry->forceFill(['confirmed_at' => now(), 'confirmed_by' => $request->user()->id])->save();
            }
        }, 3);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Abono confirmado.']);

        return back();
    }

    public function receipt(Request $request, CarePackage $carePackage, CarePackagePayment $payment): StreamedResponse
    {
        $this->authorizePackage($request, $carePackage);
        $entry = $carePackage->payments()->where('method', 'transfer')->findOrFail($payment->id);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($entry->receipt_path), 404);

        return $disk->response($entry->receipt_path, null, ['Cache-Control' => 'private, no-store'], 'inline');
    }

    public function paypal(Request $request, CarePackage $carePackage, CarePackagePayPal $checkout): Response
    {
        abort_unless($request->user()->role === UserRole::Applicant, 403);
        $this->authorizePackage($request, $carePackage);
        $amount = PayPalApi::amount($request->input('amount'));
        if (! PayPalApi::configured() || $amount === null) {
            throw ValidationException::withMessages(['amount' => 'Ingresa un importe válido y verifica que PayPal esté disponible.']);
        }

        try {
            return Inertia::location($checkout->start($carePackage, $request->user()->id, $amount));
        } catch (ServiceUnavailableHttpException $error) {
            throw ValidationException::withMessages(['paypal' => $error->getMessage()]);
        }
    }

    public function paypalReturn(Request $request, CarePackagePayment $payment, CarePackagePayPal $checkout): RedirectResponse
    {
        $this->authorizePayPal($request, $payment);
        $token = $request->query('token');
        abort_unless(is_string($token) && $token === $payment->paypal_order, 404);

        try {
            $checkout->capture($payment, $token);
        } catch (ServiceUnavailableHttpException|ValidationException) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No se pudo consultar PayPal. Reintenta desde Pagos y saldos.']);

            return to_route('patientBilling.own');
        }

        return to_route('patientBilling.own');
    }

    public function paypalCancel(Request $request, CarePackagePayment $payment): RedirectResponse
    {
        $this->authorizePayPal($request, $payment);
        $payment->newQuery()->whereKey($payment->id)->whereNull('processing_at')->whereNull('confirmed_at')
            ->whereNull('cancelled_at')->update(['cancelled_at' => now()]);

        return back();
    }

    private function authorizePayPal(Request $request, CarePackagePayment $payment): void
    {
        abort_unless($request->user()->role === UserRole::Applicant && $payment->method === 'paypal'
            && $payment->submitted_by === $request->user()->id
            && CarePackage::query()->whereKey($payment->care_package_id)->whereHas('clinicalRecord',
                fn ($query) => $query->where('patient_id', $request->user()->id))->exists(), 404);
    }

    private function authorizePackage(Request $request, CarePackage $carePackage): void
    {
        $user = $request->user();
        abort_unless($user->role === UserRole::Assistant || ($user->role === UserRole::Applicant
            && $carePackage->clinicalRecord()->where('patient_id', $user->id)->exists()), 404);
    }
}

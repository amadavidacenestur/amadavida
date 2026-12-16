<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class AppointmentTransfers
{
    /** @return array{bank: string, paid_on: string, voucher: string} */
    public function validate(Request $request, bool $receiptRequired): array
    {
        $paypal = $this->isPayPal($request->input('bank'));
        $data = $request->validate([
            'bank' => ['required', 'string', 'max:120'],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.CarbonImmutable::now(AppointmentAvailability::TIMEZONE)->toDateString()],
            'voucher' => ['required', 'string', 'max:120'],
            'receipt' => ['bail', $receiptRequired && ! $paypal ? 'required' : 'nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,webp,png,bmp,pdf', 'extensions:jpg,jpeg,webp,png,bmp,pdf'],
        ], [
            'bank.*' => 'Ingresa el nombre del banco (hasta 120 caracteres).',
            'paid_on.*' => 'Selecciona una fecha de pago válida, hasta hoy.',
            'voucher.*' => $paypal ? 'Ingresa el ID de transacción de PayPal (hasta 120 caracteres).' : 'Ingresa el número de voucher (hasta 120 caracteres).',
            'receipt.required' => 'Adjunta el comprobante de la transferencia.',
            'receipt.max' => 'El comprobante debe pesar hasta 5 MB.',
            'receipt.uploaded' => 'No se pudo cargar el comprobante. Selecciona un archivo de hasta 5 MB.',
            'receipt.*' => 'El comprobante debe ser JPG, JPEG, WebP, PNG, BMP o PDF.',
        ]);

        return [
            'bank' => $paypal ? 'PayPal' : $data['bank'],
            'paid_on' => $data['paid_on'],
            'voucher' => $paypal ? strtoupper($data['voucher']) : $data['voucher'],
        ];
    }

    /** @param Closure(?string): void $save */
    public function save(Request $request, Closure $save): void
    {
        $disk = Storage::disk('local');
        $receipt = $request->file('receipt');
        $path = $receipt instanceof UploadedFile ? $disk->putFile('appointment-transfers', $receipt, 'private') : null;

        if ($path === false) {
            throw ValidationException::withMessages(['receipt' => 'No se pudo guardar el comprobante. Vuelve a intentarlo.']);
        }

        try {
            DB::transaction(function () use ($request, $save, $path): void {
                if ($this->isPayPal($request->input('bank'))) {
                    $this->reservePayPalReference(strtoupper($request->string('voucher')->trim()->toString()));
                }

                $save($path);
            }, 3);
        } catch (Throwable $error) {
            if ($path !== null) {
                $disk->delete($path);
            }

            throw $error;
        }
    }

    private function isPayPal(mixed $bank): bool
    {
        return is_string($bank) && strcasecmp(trim($bank), 'PayPal') === 0;
    }

    private function reservePayPalReference(string $reference): void
    {
        if (DB::table('manual_paypal_references')->insertOrIgnore(['reference' => $reference]) !== 1) {
            throw ValidationException::withMessages(['voucher' => 'Ese ID de transacción de PayPal ya fue registrado.']);
        }

        foreach (['appointment_transfers', 'care_package_payments'] as $table) {
            if (DB::table($table)->whereRaw('LOWER(bank) = ?', ['paypal'])->whereRaw('UPPER(voucher) = ?', [$reference])->exists()) {
                throw ValidationException::withMessages(['voucher' => 'Ese ID de transacción de PayPal ya fue registrado.']);
            }
        }
    }
}

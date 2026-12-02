<?php

namespace App\Models;

use App\Enums\InterviewOutcome;
use App\Observers\AppointmentObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** @property InterviewOutcome|null $interview_outcome */
#[Fillable(['professional_id', 'client_id', 'created_by', 'starts_at', 'ends_at', 'held_until', 'status', 'reason', 'intake_request_id', 'interview_price_usd'])]
#[Hidden(['interview_note'])]
#[ObservedBy([AppointmentObserver::class])]
class Appointment extends Model
{
    public const string HELD = 'held';

    public const string REGISTERED = 'registered';

    public const string CONFIRMED = 'confirmed';

    protected function casts(): array
    {
        return [
            'reason' => 'encrypted',
            'interview_price_usd' => 'decimal:2',
            'interview_outcome' => InterviewOutcome::class,
            'interview_note' => 'encrypted',
        ];
    }

    /** @return BelongsTo<IntakeRequest, $this> */
    public function intakeRequest(): BelongsTo
    {
        return $this->belongsTo(IntakeRequest::class);
    }

    public function markPaymentConfirmed(?User $assistant, string $reference): void
    {
        $this->forceFill([
            'status' => self::CONFIRMED,
            'payment_verified_by' => $assistant?->id,
            'payment_verified_at' => now(),
            'payment_reference' => $reference,
        ]);
    }

    /** @return HasOne<AppointmentTransfer, $this> */
    public function transfer(): HasOne
    {
        return $this->hasOne(AppointmentTransfer::class);
    }

    /** @return HasOne<AppointmentPayPalPayment, $this> */
    public function paypalPayment(): HasOne
    {
        return $this->hasOne(AppointmentPayPalPayment::class);
    }

    public function hasPayPalPaymentInProgress(): bool
    {
        return $this->paypalPayment()->whereIn('status', [
            AppointmentPayPalPayment::PROCESSING,
            AppointmentPayPalPayment::PENDING,
            AppointmentPayPalPayment::COMPLETED,
        ])->exists();
    }

    /** @param Builder<Appointment> $query */
    public function scopeBlocking(Builder $query): void
    {
        $query->where(fn (Builder $active) => $active
            ->whereIn('status', [self::REGISTERED, self::CONFIRMED])
            ->orWhere(fn (Builder $held) => $held
                ->where('status', self::HELD)
                ->where('held_until', '>', now())));
    }
}

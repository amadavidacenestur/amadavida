<?php

namespace App\Models;

use App\Enums\InterviewOutcome;
use App\Observers\AppointmentObserver;
use App\Services\AppointmentAvailability;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** @property InterviewOutcome|null $interview_outcome */
#[Fillable(['professional_id', 'client_id', 'created_by', 'starts_at', 'ends_at', 'held_until', 'status', 'reason', 'intake_request_id', 'interview_price_usd', 'session_price_usd', 'care_package_id'])]
#[Hidden(['interview_note'])]
#[ObservedBy([AppointmentObserver::class])]
class Appointment extends Model
{
    public const string HELD = 'held';

    public const string REGISTERED = 'registered';

    public const string CONFIRMED = 'confirmed';

    public const string PAYMENT_PENDING = 'payment_pending';

    public const array SCHEDULED_STATUSES = [self::CONFIRMED, self::PAYMENT_PENDING];

    public const string CANCELLED = 'cancelled';

    public const string ATTENDED = 'attended';

    public const string NOT_ATTENDED = 'not_attended';

    protected function casts(): array
    {
        return [
            'reason' => 'encrypted',
            'interview_price_usd' => 'decimal:2',
            'session_price_usd' => 'decimal:2',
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

    public function hasOutstandingSessionBalance(): bool
    {
        return $this->attendance === self::ATTENDED
            && $this->hasUnpaidSessionRate();
    }

    public function hasUnpaidSessionRate(): bool
    {
        return in_array($this->status, self::SCHEDULED_STATUSES, true)
            && $this->attendance !== self::NOT_ATTENDED
            && $this->session_price_usd !== null
            && $this->session_price_usd > 0
            && $this->payment_verified_at === null;
    }

    /** @param Builder<Appointment> $query */
    public function scopeOutstandingSessionBalance(Builder $query): void
    {
        $query->whereIn('status', self::SCHEDULED_STATUSES)
            ->where('attendance', self::ATTENDED)->where('session_price_usd', '>', 0)->whereNull('payment_verified_at');
    }

    /** @param Builder<Appointment> $query */
    public function scopeAwaitingPayment(Builder $query): void
    {
        $query->blocking()->where(fn (Builder $payment) => $payment
            ->whereIn('status', [self::HELD, self::REGISTERED])
            ->orWhere(fn (Builder $balance) => $balance->whereIn('status', self::SCHEDULED_STATUSES)
                ->where(fn (Builder $attendance) => $attendance->whereNull('attendance')->orWhere('attendance', self::ATTENDED))
                ->where('session_price_usd', '>', 0)->whereNull('payment_verified_at')));
    }

    public function paymentDeadline(): ?CarbonImmutable
    {
        if (! in_array($this->status, [self::HELD, self::REGISTERED], true)) {
            return null;
        }

        $createdDeadline = CarbonImmutable::parse($this->created_at, 'UTC')->addHours(AppointmentAvailability::HOLD_HOURS);

        return $this->held_until === null ? $createdDeadline : $createdDeadline->min(CarbonImmutable::parse($this->held_until, 'UTC'));
    }

    public function hasActivePaymentWindow(): bool
    {
        return $this->paymentDeadline()?->gt(now()) === true;
    }

    /** @param Builder<Appointment> $query */
    public function scopeBlocking(Builder $query): void
    {
        $query->where(fn (Builder $active) => $active
            ->whereIn('status', self::SCHEDULED_STATUSES)
            ->orWhere(fn (Builder $pending) => $pending
                ->whereIn('status', [self::HELD, self::REGISTERED])
                ->where('created_at', '>', now()->subHours(AppointmentAvailability::HOLD_HOURS))
                ->where(fn (Builder $deadline) => $deadline->whereNull('held_until')->orWhere('held_until', '>', now()))));
    }
}

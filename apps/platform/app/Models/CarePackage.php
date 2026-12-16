<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property CarbonImmutable|null $expires_at
 * @property CarbonImmutable|null $expired_at
 * @property list<int>|null $expiry_reminders
 */
#[Fillable(['assigned_by', 'session_count', 'price_cents', 'expires_at'])]
class CarePackage extends Model
{
    /** @return BelongsTo<ClinicalRecord, $this> */
    public function clinicalRecord(): BelongsTo
    {
        return $this->belongsTo(ClinicalRecord::class);
    }

    /** @return HasMany<Appointment, $this> */
    public function coveredAppointments(): HasMany
    {
        return $this->hasMany(Appointment::class)->where('status', Appointment::CONFIRMED)
            ->where(fn ($query) => $query->whereNull('attendance')->orWhere('attendance', Appointment::ATTENDED));
    }

    /** @return HasMany<Appointment, $this> */
    public function completedAppointments(): HasMany
    {
        return $this->coveredAppointments()->where('attendance', Appointment::ATTENDED);
    }

    protected function casts(): array
    {
        return [
            'discount_confirmed' => 'boolean',
            'expires_at' => 'immutable_datetime',
            'expired_at' => 'immutable_datetime',
            'expiry_reminders' => 'array',
        ];
    }

    /** @param Builder<self> $query */
    public function scopeWithinValidity(Builder $query): void
    {
        $query->where(fn ($validity) => $validity->whereNull('expires_at')->orWhere('expires_at', '>', now('UTC')));
    }

    public function hasExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->lte(now('UTC'));
    }

    public function earnedCents(int $completedSessions): int
    {
        if ($this->discount_confirmed === false) {
            return $completedSessions * $this->individual_rate_cents;
        }

        $prorated = $this->price_cents * min($completedSessions, $this->session_count);

        return intdiv($prorated + intdiv($this->session_count, 2), $this->session_count);
    }

    public function payableLimitCents(?int $completedSessions = null): int
    {
        return $this->hasExpired() || $this->discount_confirmed === false
            ? $this->earnedCents($completedSessions ?? $this->completedAppointments()->count())
            : $this->price_cents;
    }

    public function isPaidInFull(): bool
    {
        $paid = array_key_exists('paid_cents', $this->getAttributes())
            ? $this->getAttribute('paid_cents')
            : $this->confirmedPayments()->sum('amount_cents');

        return (int) $paid >= $this->price_cents;
    }

    /** @return HasMany<CarePackagePayment, $this> */
    public function confirmedPayments(): HasMany
    {
        return $this->payments()->whereNotNull('confirmed_at')->whereNull('cancelled_at');
    }

    /** @return HasMany<CarePackagePayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(CarePackagePayment::class);
    }
}

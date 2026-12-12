<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['assigned_by', 'session_count', 'price_cents'])]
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
        return ['discount_confirmed' => 'boolean'];
    }

    public function earnedCents(int $completedSessions): int
    {
        if ($this->discount_confirmed === false) {
            return $completedSessions * $this->individual_rate_cents;
        }

        $prorated = $this->price_cents * min($completedSessions, $this->session_count);

        return intdiv($prorated + intdiv($this->session_count, 2), $this->session_count);
    }

    public function payableLimitCents(): int
    {
        return $this->discount_confirmed === false
            ? $this->earnedCents($this->completedAppointments()->count())
            : $this->price_cents;
    }

    /** @return HasMany<CarePackagePayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(CarePackagePayment::class);
    }
}

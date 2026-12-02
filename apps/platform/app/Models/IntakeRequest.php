<?php

namespace App\Models;

use App\Enums\InterviewOutcome;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['name', 'email', 'whatsapp', 'reason', 'data_use_accepted_at', 'data_use_notice_version'])]
#[Hidden(['discard_reason'])]
class IntakeRequest extends Model
{
    /** @return HasMany<Appointment, $this> */
    public function interviews(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /** @return HasOne<Appointment, $this> */
    public function activeInterview(): HasOne
    {
        return $this->hasOne(Appointment::class)->where(fn (Builder $query) => $query->blocking()
            ->where(fn (Builder $outcome) => $outcome->whereNull('interview_outcome')
                ->orWhere('interview_outcome', '!=', InterviewOutcome::NoShow->value)));
    }

    protected function casts(): array
    {
        return [
            'reason' => 'encrypted',
            'discard_reason' => 'encrypted',
            'data_use_accepted_at' => 'immutable_datetime',
        ];
    }
}

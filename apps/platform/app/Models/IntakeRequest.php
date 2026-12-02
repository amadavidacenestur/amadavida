<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['name', 'email', 'whatsapp', 'reason', 'data_use_accepted_at', 'data_use_notice_version'])]
class IntakeRequest extends Model
{
    /** @return HasOne<Appointment, $this> */
    public function activeInterview(): HasOne
    {
        return $this->hasOne(Appointment::class)->where(fn (Builder $query) => $query->blocking());
    }

    protected function casts(): array
    {
        return [
            'reason' => 'encrypted',
            'data_use_accepted_at' => 'immutable_datetime',
        ];
    }
}

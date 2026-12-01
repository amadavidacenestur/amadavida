<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['professional_id', 'client_id', 'created_by', 'starts_at', 'ends_at', 'held_until', 'status', 'reason'])]
class Appointment extends Model
{
    public const string HELD = 'held';

    public const string REGISTERED = 'registered';

    public const string CONFIRMED = 'confirmed';

    protected function casts(): array
    {
        return ['reason' => 'encrypted'];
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

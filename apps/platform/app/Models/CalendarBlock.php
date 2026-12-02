<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['professional_id', 'title', 'starts_at', 'ends_at'])]
#[Hidden(['title'])]
class CalendarBlock extends Model
{
    protected function casts(): array
    {
        return ['title' => 'encrypted'];
    }

    /** @param Builder<CalendarBlock> $query */
    public function scopeOverlapping(Builder $query, CarbonImmutable $start, CarbonImmutable $end): void
    {
        $query->where('starts_at', '<', $end)->where('ends_at', '>', $start);
    }
}

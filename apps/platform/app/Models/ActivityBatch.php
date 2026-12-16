<?php

namespace App\Models;

use Database\Factories\ActivityBatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'area', 'category', 'description', 'estimated_weeks', 'professional_id'])]
class ActivityBatch extends Model
{
    /** @use HasFactory<ActivityBatchFactory> */
    use HasFactory;

    /** @param Builder<self> $query */
    public function scopeVisibleTo(Builder $query, User $professional): void
    {
        $query->where(fn (Builder $visibility) => $visibility->whereNull('professional_id')->orWhere('professional_id', $professional->id));
    }

    /** @return HasMany<ActivityBatchItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(ActivityBatchItem::class)->orderBy('order');
    }
}

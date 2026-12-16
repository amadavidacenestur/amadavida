<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property CarbonImmutable|null $starts_on
 * @property CarbonImmutable|null $due_on
 * @property CarbonImmutable|null $reviewed_at
 * @property CarbonImmutable|null $completed_at
 */
#[Fillable(['patient_id', 'assigned_by', 'template_id', 'title', 'instructions', 'due_on', 'progress', 'completed_at', 'starts_on', 'frequency', 'assignment_notes', 'activity_batch_item_id'])]
class TherapeuticActivity extends Model
{
    /** @return BelongsTo<User, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    /** @return BelongsTo<TherapeuticActivityTemplate, $this> */
    public function template(): BelongsTo
    {
        return $this->belongsTo(TherapeuticActivityTemplate::class, 'template_id');
    }

    /** @return HasMany<TherapeuticActivityFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(TherapeuticActivityFile::class, 'activity_id');
    }

    protected function casts(): array
    {
        return [
            'title' => 'encrypted',
            'instructions' => 'encrypted',
            'progress' => 'encrypted',
            'due_on' => 'immutable_date',
            'starts_on' => 'immutable_date',
            'assignment_notes' => 'encrypted',
            'completed_at' => 'immutable_datetime',
            'reviewed_at' => 'immutable_datetime',
        ];
    }
}

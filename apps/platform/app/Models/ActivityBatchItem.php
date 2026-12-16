<?php

namespace App\Models;

use Database\Factories\ActivityBatchItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['activity_batch_id', 'template_id', 'order', 'suggested_week', 'frequency'])]
class ActivityBatchItem extends Model
{
    /** @use HasFactory<ActivityBatchItemFactory> */
    use HasFactory;

    public $timestamps = false;

    /** @return BelongsTo<TherapeuticActivityTemplate, $this> */
    public function template(): BelongsTo
    {
        return $this->belongsTo(TherapeuticActivityTemplate::class, 'template_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['professional_id', 'title', 'instructions'])]
class TherapeuticActivityTemplate extends Model
{
    /** @return HasMany<TherapeuticActivityFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(TherapeuticActivityFile::class, 'template_id');
    }

    protected function casts(): array
    {
        return ['title' => 'encrypted', 'instructions' => 'encrypted'];
    }
}

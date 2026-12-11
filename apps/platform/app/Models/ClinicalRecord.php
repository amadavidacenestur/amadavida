<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property array<string, string|null>|null $fields */
#[Fillable(['patient_id', 'interview_id', 'fields'])]
class ClinicalRecord extends Model
{
    /** @return HasMany<ClinicalNote, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(ClinicalNote::class);
    }

    /** @return HasMany<CarePackage, $this> */
    public function carePackages(): HasMany
    {
        return $this->hasMany(CarePackage::class);
    }

    protected function casts(): array
    {
        return ['fields' => 'encrypted:array'];
    }
}

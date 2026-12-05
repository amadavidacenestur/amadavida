<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/**
 * @property CarbonImmutable|null $submitted_at
 * @property CarbonImmutable|null $reviewed_at
 */
#[Fillable(['client_id', 'assigned_by', 'template', 'version', 'patient_name', 'series_id', 'assigner_name', 'instructions'])]
#[Hidden(['signed_path'])]
class Consent extends Model
{
    public const string TEMPLATE_VERSION = 'v1';

    public const string ADULT = 'adult';

    public const string CHILD_ADOLESCENT = 'child-adolescent';

    protected function casts(): array
    {
        return [
            'patient_name' => 'encrypted',
            'instructions' => 'encrypted',
            'signers' => 'encrypted',
            'submitted_at' => 'immutable_datetime',
            'reviewed_at' => 'immutable_datetime',
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'email', 'whatsapp', 'reason', 'data_use_accepted_at', 'data_use_notice_version'])]
class IntakeRequest extends Model
{
    protected function casts(): array
    {
        return [
            'reason' => 'encrypted',
            'data_use_accepted_at' => 'immutable_datetime',
        ];
    }
}

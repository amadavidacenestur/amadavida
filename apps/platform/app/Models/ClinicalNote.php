<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['author_id', 'appointment_id', 'author_name', 'session_date', 'content'])]
class ClinicalNote extends Model
{
    protected function casts(): array
    {
        return ['content' => 'encrypted'];
    }
}

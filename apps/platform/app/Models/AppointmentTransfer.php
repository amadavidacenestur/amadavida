<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['appointment_id', 'submitted_by', 'bank', 'paid_on', 'voucher', 'receipt_path'])]
class AppointmentTransfer extends Model {}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['submitted_by', 'amount_cents', 'bank', 'paid_on', 'voucher', 'receipt_path'])]
#[Hidden(['receipt_path'])]
class CarePackagePayment extends Model {}

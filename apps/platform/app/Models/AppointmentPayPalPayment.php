<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** @property string $amount */
#[Fillable(['appointment_id', 'amount'])]
class AppointmentPayPalPayment extends Model
{
    use HasUuids;

    public const string CREATED = 'created';

    public const string PROCESSING = 'processing';

    public const string PENDING = 'pending';

    public const string DENIED = 'denied';

    public const string COMPLETED = 'completed';

    protected $table = 'appointment_paypal_payments';

    protected $attributes = ['status' => self::CREATED];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'applied_at' => 'immutable_datetime'];
    }
}

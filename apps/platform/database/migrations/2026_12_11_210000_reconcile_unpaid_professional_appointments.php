<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('appointments')
            ->where('status', 'confirmed')
            ->whereColumn('created_by', 'professional_id')
            ->whereNotNull('client_id')
            ->whereNull('intake_request_id')
            ->whereNull('care_package_id')
            ->where('session_price_usd', '>', 0)
            ->whereNull('payment_verified_at')
            ->where(fn ($attendance) => $attendance->whereNull('attendance')->orWhere('attendance', 'attended'))
            ->update(['status' => 'payment_pending']);
    }

    public function down(): void
    {
        // Rows corrected here share the same status as appointments booked after this migration.
    }
};

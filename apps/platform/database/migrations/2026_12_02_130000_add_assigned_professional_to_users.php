<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('assigned_professional_id')->nullable()->constrained('users')->nullOnDelete();
        });

        $firstAppointments = DB::table('appointments')
            ->whereNotNull('client_id')
            ->whereNull('intake_request_id')
            ->groupBy('client_id')
            ->selectRaw('min(id) as appointment_id');

        DB::table('appointments')->whereIn('id', $firstAppointments)
            ->select(['id', 'client_id', 'professional_id'])
            ->chunkById(250, function ($appointments): void {
                foreach ($appointments as $appointment) {
                    DB::table('users')->where('id', $appointment->client_id)
                        ->update(['assigned_professional_id' => $appointment->professional_id]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('assigned_professional_id'));
    }
};

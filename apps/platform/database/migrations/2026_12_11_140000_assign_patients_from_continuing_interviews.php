<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('appointments')
            ->join('users as professionals', 'professionals.id', '=', 'appointments.professional_id')
            ->where('professionals.role', 'professional')
            ->whereNotNull('appointments.intake_request_id')
            ->whereNotNull('appointments.client_id')
            ->where('appointments.interview_outcome', 'continue')
            ->where('appointments.status', 'confirmed')
            ->selectRaw('appointments.client_id as patient_id, min(appointments.professional_id) as professional_id')
            ->groupBy('appointments.client_id')
            ->havingRaw('count(distinct appointments.professional_id) = 1')
            ->chunkById(200, function ($patients): void {
                foreach ($patients as $patient) {
                    DB::table('users')->where('id', $patient->patient_id)
                        ->where('role', 'applicant')->whereNull('assigned_professional_id')
                        ->update(['assigned_professional_id' => $patient->professional_id]);
                }
            }, 'appointments.client_id', 'patient_id');
    }

    public function down(): void
    {
        // Backfilled assignments may already be in use by clinical workflows.
    }
};

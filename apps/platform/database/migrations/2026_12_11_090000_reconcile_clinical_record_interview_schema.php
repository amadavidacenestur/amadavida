<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('clinical_records', 'interview_id')) {
            Schema::table('clinical_records', function (Blueprint $table): void {
                $table->foreignId('patient_id')->nullable()->change();
                $table->foreignId('interview_id')->nullable()->unique()->constrained('appointments')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        // The original migration owns these columns on a fresh installation.
    }
};

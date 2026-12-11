<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->string('attendance')->nullable();
            $table->timestamp('attendance_recorded_at')->nullable();
            $table->foreignId('attendance_recorded_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('care_packages', function (Blueprint $table): void {
            $table->boolean('discount_confirmed')->nullable();
            $table->unsignedInteger('individual_rate_cents')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('attendance_recorded_by');
            $table->dropColumn(['attendance', 'attendance_recorded_at']);
        });

        Schema::table('care_packages', function (Blueprint $table): void {
            $table->dropColumn(['discount_confirmed', 'individual_rate_cents']);
        });
    }
};

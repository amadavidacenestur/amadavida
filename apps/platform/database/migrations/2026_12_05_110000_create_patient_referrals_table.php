<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_referrals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('source_professional_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('target_professional_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('description');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_referrals');
    }
};

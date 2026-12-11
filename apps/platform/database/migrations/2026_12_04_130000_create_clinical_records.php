<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinical_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_id')->nullable()->unique()->constrained('users')->restrictOnDelete();
            $table->foreignId('interview_id')->nullable()->unique()->constrained('appointments')->restrictOnDelete();
            $table->longText('fields');
            $table->timestamps();
        });

        Schema::create('clinical_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinical_record_id')->constrained()->restrictOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('author_name');
            $table->date('session_date');
            $table->longText('content');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical_notes');
        Schema::dropIfExists('clinical_records');
    }
};

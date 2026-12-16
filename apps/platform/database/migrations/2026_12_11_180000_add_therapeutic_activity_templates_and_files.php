<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('therapeutic_activity_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('professional_id')->constrained('users')->restrictOnDelete();
            $table->text('title');
            $table->text('instructions');
            $table->timestamps();
        });

        Schema::create('therapeutic_activity_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('activity_id')->nullable()->constrained('therapeutic_activities')->restrictOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('therapeutic_activity_templates')->restrictOnDelete();
            $table->string('kind');
            $table->text('name');
            $table->string('path');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('therapeutic_activity_files');
        Schema::dropIfExists('therapeutic_activity_templates');
    }
};

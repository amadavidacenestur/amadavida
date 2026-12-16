<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('therapeutic_activity_templates', function (Blueprint $table): void {
            $table->foreignId('revision_root_id')->nullable()->constrained('therapeutic_activity_templates')->restrictOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('superseded_at')->nullable();
            $table->unique(['revision_root_id', 'version']);
        });
        Schema::table('therapeutic_activities', function (Blueprint $table): void {
            $table->foreignId('template_id')->nullable()->constrained('therapeutic_activity_templates')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('therapeutic_activities', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('template_id');
        });
        Schema::table('therapeutic_activity_templates', function (Blueprint $table): void {
            $table->dropUnique(['revision_root_id', 'version']);
            $table->dropConstrainedForeignId('revision_root_id');
            $table->dropColumn(['version', 'superseded_at']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('therapeutic_activity_templates', function (Blueprint $table): void {
            $table->timestamp('archived_at')->nullable();
        });

        Schema::table('activity_batches', function (Blueprint $table): void {
            $table->foreignId('professional_id')->nullable()->constrained('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('activity_batches', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('professional_id');
        });

        Schema::table('therapeutic_activity_templates', function (Blueprint $table): void {
            $table->dropColumn('archived_at');
        });
    }
};

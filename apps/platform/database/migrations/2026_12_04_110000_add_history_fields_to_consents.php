<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consents', function (Blueprint $table): void {
            $table->foreignId('series_id')->nullable()->constrained('consents')->restrictOnDelete();
            $table->string('assigner_name')->nullable();
            $table->text('instructions')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('consents', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('series_id');
            $table->dropColumn(['assigner_name', 'instructions']);
        });
    }
};

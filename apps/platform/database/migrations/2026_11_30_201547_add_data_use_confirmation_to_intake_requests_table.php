<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('intake_requests', function (Blueprint $table) {
            $table->timestamp('data_use_accepted_at')->nullable();
            $table->string('data_use_notice_version', 24)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('intake_requests', function (Blueprint $table) {
            $table->dropColumn(['data_use_accepted_at', 'data_use_notice_version']);
        });
    }
};

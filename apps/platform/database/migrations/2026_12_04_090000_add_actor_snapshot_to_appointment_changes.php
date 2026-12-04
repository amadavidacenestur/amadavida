<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointment_changes', function (Blueprint $table): void {
            $table->string('actor_name')->nullable();
            $table->string('actor_role')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('appointment_changes', function (Blueprint $table): void {
            $table->dropColumn(['actor_name', 'actor_role']);
        });
    }
};

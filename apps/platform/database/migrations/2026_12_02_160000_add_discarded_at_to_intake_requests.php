<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('intake_requests', function (Blueprint $table): void {
            $table->timestamp('discarded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('intake_requests', fn (Blueprint $table) => $table->dropColumn('discarded_at'));
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->unsignedBigInteger('client_id')->nullable()->change();
            $table->foreignId('intake_request_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('interview_price_usd', 10, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('intake_request_id');
            $table->dropColumn('interview_price_usd');
            $table->unsignedBigInteger('client_id')->nullable(false)->change();
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manual_paypal_references', function (Blueprint $table): void {
            $table->string('reference', 120)->primary();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manual_paypal_references');
    }
};

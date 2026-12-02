<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_paypal_payments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('appointment_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('status', 16)->default('created');
            $table->string('order_id', 64)->nullable()->unique();
            $table->text('approval_url')->nullable();
            $table->string('capture_id', 64)->nullable()->unique();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_paypal_payments');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('care_package_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('care_package_id')->constrained()->restrictOnDelete();
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('amount_cents');
            $table->string('bank', 120)->nullable();
            $table->date('paid_on')->nullable();
            $table->string('voucher', 120)->nullable();
            $table->string('receipt_path')->nullable();
            $table->string('method')->default('transfer');
            $table->uuid('paypal_reference')->nullable()->unique();
            $table->string('paypal_order')->nullable()->unique();
            $table->string('paypal_capture')->nullable()->unique();
            $table->text('approval_url')->nullable();
            $table->timestamp('processing_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
            $table->unique(['care_package_id', 'bank', 'paid_on', 'voucher']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('care_package_payments');
    }
};

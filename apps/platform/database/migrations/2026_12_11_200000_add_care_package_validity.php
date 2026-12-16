<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('care_packages', function (Blueprint $table): void {
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('expired_at')->nullable();
            $table->unsignedInteger('expired_sessions')->default(0);
            $table->json('expiry_reminders')->nullable();
        });

        Schema::create('care_package_extensions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('care_package_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('previous_expires_at')->nullable();
            $table->timestamp('expires_at');
            $table->text('reason');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('care_package_extensions');
        Schema::table('care_packages', function (Blueprint $table): void {
            $table->dropIndex(['expires_at']);
            $table->dropColumn(['expires_at', 'expired_at', 'expired_sessions', 'expiry_reminders']);
        });
    }
};

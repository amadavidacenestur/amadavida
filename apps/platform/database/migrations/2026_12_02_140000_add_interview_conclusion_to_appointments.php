<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->string('interview_outcome', 16)->nullable();
            $table->text('interview_note')->nullable();
            $table->timestamp('interview_concluded_at')->nullable();
            $table->foreignId('interview_referral_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('interview_referral_id');
            $table->dropColumn(['interview_outcome', 'interview_note', 'interview_concluded_at']);
        });
    }
};

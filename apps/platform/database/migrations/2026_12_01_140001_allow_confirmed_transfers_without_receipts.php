<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointment_transfers', function (Blueprint $table): void {
            $table->string('receipt_path')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('appointment_transfers')->whereNull('receipt_path')->update(['receipt_path' => '']);

        Schema::table('appointment_transfers', function (Blueprint $table): void {
            $table->string('receipt_path')->change();
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('therapeutic_activity_templates', function (Blueprint $table): void {
            $table->string('category', 100)->nullable();
            $table->index(['professional_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::table('therapeutic_activity_templates', function (Blueprint $table): void {
            $table->dropIndex(['professional_id', 'category']);
            $table->dropColumn('category');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('therapeutic_activity_templates', function (Blueprint $table): void {
            $table->foreignId('professional_id')->nullable()->change();
            $table->string('scope', 10)->default('custom');
            $table->string('code', 30)->nullable();
            $table->string('area', 24)->nullable();
            $table->string('category_slug', 64)->nullable();
            $table->longText('clinical_profile')->nullable();
            $table->longText('instructions')->change();
            $table->unique(['scope', 'code', 'version']);
            $table->index(['scope', 'category_slug', 'superseded_at'], 'activity_catalog_scope_category_index');
        });

        Schema::table('therapeutic_activities', function (Blueprint $table): void {
            $table->longText('instructions')->change();
        });
    }

    public function down(): void
    {
        Schema::table('therapeutic_activity_templates', function (Blueprint $table): void {
            $table->dropIndex('activity_catalog_scope_category_index');
            $table->dropUnique(['scope', 'code', 'version']);
            $table->dropColumn(['scope', 'code', 'area', 'category_slug', 'clinical_profile']);
        });
    }
};

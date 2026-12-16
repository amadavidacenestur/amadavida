<?php

use App\Enums\ActivityCategory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (ActivityCategory::cases() as $category) {
            $legacy = str_replace('_', '-', $category->value);
            if ($legacy !== $category->value) {
                DB::table('therapeutic_activity_templates')->where('category_slug', $legacy)
                    ->update(['category_slug' => $category->value, 'category' => $category->value]);
            }
        }

        Schema::create('activity_batches', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('area');
            $table->string('category');
            $table->text('description');
            $table->unsignedSmallInteger('estimated_weeks');
            $table->timestamps();
        });

        Schema::create('activity_batch_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('activity_batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('template_id')->constrained('therapeutic_activity_templates')->restrictOnDelete();
            $table->unsignedSmallInteger('order');
            $table->unsignedSmallInteger('suggested_week');
            $table->string('frequency')->nullable();
            $table->unique(['activity_batch_id', 'order']);
        });

        Schema::table('therapeutic_activities', function (Blueprint $table): void {
            $table->date('starts_on')->nullable();
            $table->string('frequency')->nullable();
            $table->text('assignment_notes')->nullable();
            $table->foreignId('activity_batch_item_id')->nullable()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('therapeutic_activities', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('activity_batch_item_id');
            $table->dropColumn(['starts_on', 'frequency', 'assignment_notes']);
        });

        Schema::dropIfExists('activity_batch_items');
        Schema::dropIfExists('activity_batches');

        foreach (ActivityCategory::cases() as $category) {
            $legacy = str_replace('_', '-', $category->value);
            if ($legacy !== $category->value) {
                DB::table('therapeutic_activity_templates')->where('category_slug', $category->value)
                    ->update(['category_slug' => $legacy, 'category' => $legacy]);
            }
        }
    }
};

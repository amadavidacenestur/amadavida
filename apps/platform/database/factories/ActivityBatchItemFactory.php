<?php

namespace Database\Factories;

use App\Enums\ActivityScope;
use App\Models\ActivityBatch;
use App\Models\ActivityBatchItem;
use App\Models\TherapeuticActivityTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ActivityBatchItem> */
class ActivityBatchItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'activity_batch_id' => ActivityBatch::factory(),
            'template_id' => fn () => TherapeuticActivityTemplate::query()->create([
                'scope' => ActivityScope::System->value,
                'title' => fake()->sentence(),
                'instructions' => fake()->paragraph(),
            ])->id,
            'order' => 1,
            'suggested_week' => 1,
        ];
    }
}

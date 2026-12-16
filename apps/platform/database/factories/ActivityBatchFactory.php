<?php

namespace Database\Factories;

use App\Enums\ActivityArea;
use App\Enums\ActivityCategory;
use App\Models\ActivityBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ActivityBatch> */
class ActivityBatchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->numerify('LOT-PSI-###'),
            'name' => fake()->sentence(),
            'area' => ActivityArea::Psychology->value,
            'category' => ActivityCategory::EmotionalRegulation->value,
            'description' => fake()->paragraph(),
            'estimated_weeks' => 4,
        ];
    }
}

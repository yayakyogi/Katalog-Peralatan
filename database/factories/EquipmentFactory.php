<?php

namespace Database\Factories;

use App\Enums\EquipmentStatus;
use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Equipment>
 */
class EquipmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('EQ-####'),
            'name' => fake()->words(3, true),
            'category_id' => Category::factory(),
            'status' => EquipmentStatus::Available->value,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => EquipmentStatus::Inactive->value]);
    }
}

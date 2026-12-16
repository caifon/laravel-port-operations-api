<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Warehouse>
 */
class WarehouseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Terminal '.fake()->city(),
            'code' => fake()->unique()->bothify('TERM-##'),
            'city' => fake()->city(),
            'capacity_containers' => fake()->numberBetween(500, 8000),
        ];
    }
}

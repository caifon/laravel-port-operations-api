<?php

namespace Database\Factories;

use App\Enums\ContainerStatus;
use App\Models\Client;
use App\Models\Container;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Container>
 */
class ContainerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'warehouse_id' => Warehouse::factory(),
            // Formato ISO 6346 simplificado: 4 letras + 7 digitos.
            'code' => fake()->unique()->regexify('[A-Z]{4}[0-9]{7}'),
            'type' => fake()->randomElement(['20ft', '40ft', '40hc', 'reefer']),
            'status' => ContainerStatus::Disponivel,
            'gross_weight_kg' => fake()->randomFloat(2, 2000, 30000),
        ];
    }

    public function inOperation(): static
    {
        return $this->state(fn () => ['status' => ContainerStatus::EmOperacao]);
    }
}

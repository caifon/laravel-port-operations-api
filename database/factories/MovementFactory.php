<?php

namespace Database\Factories;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Models\Container;
use App\Models\Movement;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Movement>
 */
class MovementFactory extends Factory
{
    public function definition(): array
    {
        $startedAt = fake()->dateTimeBetween('-60 days', '-2 days');

        return [
            'container_id' => Container::factory(),
            'warehouse_id' => Warehouse::factory(),
            'origin_warehouse_id' => null,
            'type' => fake()->randomElement(MovementType::cases()),
            'status' => MovementStatus::Fechada,
            'started_at' => $startedAt,
            'finished_at' => fake()->dateTimeBetween($startedAt, 'now'),
            'notes' => null,
        ];
    }

    public function open(): static
    {
        return $this->state(fn () => [
            'status' => MovementStatus::Aberta,
            'started_at' => now()->subHours(fake()->numberBetween(1, 48)),
            'finished_at' => null,
        ]);
    }
}

<?php

namespace Database\Seeders;

use App\Enums\ContainerStatus;
use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Models\Client;
use App\Models\Container;
use App\Models\Movement;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

/**
 * Dados fictícios de operação portuária, so para desenvolvimento e demonstração.
 * Nenhum nome aqui corresponde a cliente ou terminal real.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $warehouses = collect([
            ['name' => 'Terminal Alfa', 'code' => 'TERM-ALFA', 'city' => 'Salvador', 'capacity_containers' => 6000],
            ['name' => 'Terminal Bravo', 'code' => 'TERM-BRAVO', 'city' => 'Ilhéus', 'capacity_containers' => 2500],
            ['name' => 'Centro Logístico Charlie', 'code' => 'CL-CHARLIE', 'city' => 'Camaçari', 'capacity_containers' => 4000],
            ['name' => 'Pátio Delta', 'code' => 'PATIO-DELTA', 'city' => 'Aratu', 'capacity_containers' => 1500],
        ])->map(fn (array $data) => Warehouse::create($data));

        $clients = collect([
            'Importadora Horizonte Ltda',
            'Agroexportadora Vale Verde S.A.',
            'Indústria Química Litoral Ltda',
            'Distribuidora Serra Azul Ltda',
            'Mineração Chapada S.A.',
            'Alimentos Boa Praça Ltda',
        ])->map(fn (string $name) => Client::factory()->create(['name' => $name]));

        $containers = collect();
        foreach ($clients as $client) {
            $containers = $containers->merge(
                Container::factory()
                    ->count(random_int(5, 9))
                    ->for($client)
                    ->state(fn () => ['warehouse_id' => $warehouses->random()->id])
                    ->create()
            );
        }

        foreach ($containers as $container) {
            // Histórico fechado: 0 a 4 movimentações antigas por container.
            Movement::factory()
                ->count(random_int(0, 4))
                ->for($container)
                ->state(fn () => [
                    'warehouse_id' => $warehouses->random()->id,
                    'type' => fake()->randomElement(MovementType::cases()),
                ])
                ->create();

            // Cerca de 1/3 dos contêineres com movimentação aberta agora,
            // respeitando a regra de no máximo uma aberta por container.
            if (random_int(1, 3) === 1) {
                $warehouse = $warehouses->random();

                Movement::factory()
                    ->open()
                    ->for($container)
                    ->create([
                        'warehouse_id' => $warehouse->id,
                        'type' => fake()->randomElement(MovementType::cases()),
                        'status' => MovementStatus::Aberta,
                    ]);

                $container->update([
                    'status' => ContainerStatus::EmOperacao,
                    'warehouse_id' => $warehouse->id,
                ]);
            }
        }
    }
}

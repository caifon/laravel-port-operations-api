<?php

namespace Tests\Feature;

use App\Enums\ContainerStatus;
use App\Models\Container;
use App\Models\Movement;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MovementApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_registers_a_movement_and_updates_the_container(): void
    {
        $container = Container::factory()->create();
        $warehouse = Warehouse::factory()->create();

        $response = $this->postJson('/api/movements', [
            'container_id' => $container->id,
            'warehouse_id' => $warehouse->id,
            'type' => 'entrada',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.type', 'entrada')
            ->assertJsonPath('data.status', 'aberta')
            ->assertJsonPath('data.container.id', $container->id)
            ->assertJsonPath('data.warehouse.id', $warehouse->id);

        $this->assertDatabaseHas('movements', [
            'container_id' => $container->id,
            'warehouse_id' => $warehouse->id,
            'status' => 'aberta',
        ]);
        $this->assertDatabaseHas('containers', [
            'id' => $container->id,
            'warehouse_id' => $warehouse->id,
            'status' => ContainerStatus::EmOperacao->value,
        ]);
    }

    public function test_rejects_a_second_open_movement_for_the_same_container(): void
    {
        $container = Container::factory()->inOperation()->create();
        Movement::factory()->open()->for($container)->create();
        $warehouse = Warehouse::factory()->create();

        $this->postJson('/api/movements', [
            'container_id' => $container->id,
            'warehouse_id' => $warehouse->id,
            'type' => 'saida',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('container_id')
            ->assertJsonPath(
                'errors.container_id.0',
                'Este contêiner já possui uma movimentação aberta. Feche a movimentação atual antes de registrar outra.'
            );

        $this->assertDatabaseCount('movements', 1);
    }

    public function test_closes_a_movement_and_frees_the_container(): void
    {
        $container = Container::factory()->inOperation()->create();
        $movement = Movement::factory()->open()->for($container)->create();

        $this->patchJson('/api/movements/'.$movement->id.'/close')
            ->assertOk()
            ->assertJsonPath('data.status', 'fechada')
            ->assertJsonPath('data.container.status', 'disponivel');

        $this->assertNotNull($movement->fresh()->finished_at);
        $this->assertSame(ContainerStatus::Disponivel, $container->fresh()->status);
    }

    public function test_allows_a_new_movement_after_closing_the_previous_one(): void
    {
        $container = Container::factory()->inOperation()->create();
        $movement = Movement::factory()->open()->for($container)->create();
        $warehouse = Warehouse::factory()->create();

        $this->patchJson('/api/movements/'.$movement->id.'/close')->assertOk();

        $this->postJson('/api/movements', [
            'container_id' => $container->id,
            'warehouse_id' => $warehouse->id,
            'type' => 'transferencia',
        ])->assertCreated()->assertJsonPath('data.type', 'transferencia');

        $this->assertDatabaseCount('movements', 2);
    }

    public function test_rejects_closing_an_already_closed_movement(): void
    {
        $movement = Movement::factory()->create(); // factory padrao: fechada

        $this->patchJson('/api/movements/'.$movement->id.'/close')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('movement');
    }

    public function test_validates_movement_payload(): void
    {
        $container = Container::factory()->create();
        $warehouse = Warehouse::factory()->create();

        // Tipo fora do enum.
        $this->postJson('/api/movements', [
            'container_id' => $container->id,
            'warehouse_id' => $warehouse->id,
            'type' => 'teletransporte',
        ])->assertUnprocessable()->assertJsonValidationErrors('type');

        // Container inexistente.
        $this->postJson('/api/movements', [
            'container_id' => 99999,
            'warehouse_id' => $warehouse->id,
            'type' => 'entrada',
        ])->assertUnprocessable()->assertJsonValidationErrors('container_id');

        // Origem igual ao destino numa transferencia.
        $this->postJson('/api/movements', [
            'container_id' => $container->id,
            'warehouse_id' => $warehouse->id,
            'origin_warehouse_id' => $warehouse->id,
            'type' => 'transferencia',
        ])->assertUnprocessable()->assertJsonValidationErrors('origin_warehouse_id');

        $this->assertDatabaseCount('movements', 0);
    }

    public function test_lists_movements_filtered_by_status_and_type(): void
    {
        Movement::factory()->open()->count(2)->create(['type' => 'entrada']);
        Movement::factory()->count(3)->create(['type' => 'saida']);

        $this->getJson('/api/movements?status=aberta')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/movements?type=saida')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }
}

<?php

namespace Tests\Feature;

use App\Enums\ContainerStatus;
use App\Models\Container;
use App\Models\Warehouse;
use App\Services\MovementService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Testa a camada de servico direto, sem HTTP, incluindo o rollback
 * da transacao quando a escrita da movimentacao falha no banco.
 */
class MovementServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_rolls_back_container_update_when_movement_insert_fails(): void
    {
        $originalWarehouse = Warehouse::factory()->create();
        $destination = Warehouse::factory()->create();
        $container = Container::factory()->create([
            'warehouse_id' => $originalWarehouse->id,
            'status' => ContainerStatus::Disponivel,
        ]);

        $service = app(MovementService::class);

        try {
            // origin_warehouse_id inexistente: o update do container acontece
            // antes do insert da movimentacao, que viola a foreign key.
            // Sem transacao, o container ficaria alterado mesmo com erro.
            $service->register([
                'container_id' => $container->id,
                'warehouse_id' => $destination->id,
                'origin_warehouse_id' => 99999,
                'type' => 'transferencia',
            ]);

            $this->fail('Era esperado QueryException por violacao de foreign key.');
        } catch (QueryException) {
            $container->refresh();

            $this->assertSame($originalWarehouse->id, $container->warehouse_id);
            $this->assertSame(ContainerStatus::Disponivel, $container->status);
            $this->assertDatabaseCount('movements', 0);
        }
    }

    public function test_register_creates_open_movement_with_started_at_default(): void
    {
        $container = Container::factory()->create();
        $warehouse = Warehouse::factory()->create();

        $movement = app(MovementService::class)->register([
            'container_id' => $container->id,
            'warehouse_id' => $warehouse->id,
            'type' => 'entrada',
        ]);

        $this->assertSame('aberta', $movement->status->value);
        $this->assertNotNull($movement->started_at);
        $this->assertNull($movement->finished_at);
    }
}

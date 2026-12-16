<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Container;
use App\Models\Movement;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_movements_by_client_aggregates_with_join_and_group_by(): void
    {
        $busyClient = Client::factory()->create(['name' => 'Cliente Movimentado']);
        $quietClient = Client::factory()->create(['name' => 'Cliente Parado']);

        $containerA = Container::factory()->for($busyClient)->create();
        $containerB = Container::factory()->for($busyClient)->create();
        Movement::factory()->for($containerA)->create(['type' => 'entrada']);
        Movement::factory()->for($containerA)->create(['type' => 'saida']);
        Movement::factory()->open()->for($containerB)->create(['type' => 'transferencia']);

        $containerC = Container::factory()->for($quietClient)->create();
        Movement::factory()->for($containerC)->create(['type' => 'entrada']);

        $response = $this->getJson('/api/reports/movements-by-client')->assertOk();

        $rows = collect($response->json('data'));
        $busy = $rows->firstWhere('client_id', $busyClient->id);

        $this->assertSame(2, (int) $busy['total_containers']);
        $this->assertSame(3, (int) $busy['total_movements']);
        $this->assertSame(1, (int) $busy['open_movements']);
        $this->assertSame(1, (int) $busy['entries']);
        $this->assertSame(1, (int) $busy['exits']);
        $this->assertSame(1, (int) $busy['transfers']);
        // Ordenado por volume: o cliente movimentado vem primeiro.
        $this->assertSame($busyClient->id, (int) $rows->first()['client_id']);
    }

    public function test_movements_by_client_having_filters_by_minimum(): void
    {
        $busyClient = Client::factory()->create();
        $container = Container::factory()->for($busyClient)->create();
        Movement::factory()->count(3)->for($container)->create();

        $quietContainer = Container::factory()->create();
        Movement::factory()->for($quietContainer)->create();

        $response = $this->getJson('/api/reports/movements-by-client?min_movements=2')
            ->assertOk();

        $this->assertCount(1, $response->json('data'));
        $this->assertSame($busyClient->id, (int) $response->json('data.0.client_id'));
    }

    public function test_movements_by_client_respects_period_filter(): void
    {
        $client = Client::factory()->create();
        $container = Container::factory()->for($client)->create();
        Movement::factory()->for($container)->create([
            'started_at' => now()->subDays(90),
            'finished_at' => now()->subDays(89),
        ]);
        Movement::factory()->for($container)->create([
            'started_at' => now()->subDays(2),
            'finished_at' => now()->subDay(),
        ]);

        $from = now()->subDays(7)->toDateString();
        $response = $this->getJson('/api/reports/movements-by-client?from='.$from)->assertOk();

        $this->assertSame(1, (int) $response->json('data.0.total_movements'));
    }

    public function test_movements_by_warehouse_includes_empty_warehouses(): void
    {
        $busyWarehouse = Warehouse::factory()->create(['name' => 'Terminal Movimentado']);
        $emptyWarehouse = Warehouse::factory()->create(['name' => 'Terminal Vazio']);

        Movement::factory()->count(2)->create(['warehouse_id' => $busyWarehouse->id]);
        Movement::factory()->open()->create(['warehouse_id' => $busyWarehouse->id]);
        Container::factory()->count(4)->create(['warehouse_id' => $busyWarehouse->id]);

        $response = $this->getJson('/api/reports/movements-by-warehouse')->assertOk();
        $rows = collect($response->json('data'));

        $busy = $rows->firstWhere('warehouse_id', $busyWarehouse->id);
        $empty = $rows->firstWhere('warehouse_id', $emptyWarehouse->id);

        $this->assertSame(3, (int) $busy['total_movements']);
        $this->assertSame(1, (int) $busy['open_movements']);
        $this->assertSame(2, (int) $busy['closed_movements']);
        $this->assertSame(4, (int) $busy['containers_on_site']);

        // LEFT JOIN: armazem sem movimentacao aparece zerado, nao some.
        $this->assertNotNull($empty);
        $this->assertSame(0, (int) $empty['total_movements']);
    }

    public function test_idle_containers_uses_left_join_anti_pattern(): void
    {
        $idleContainer = Container::factory()->create(['code' => 'AAAA1111111']);
        Movement::factory()->for($idleContainer)->create([
            'started_at' => now()->subDays(60),
            'finished_at' => now()->subDays(59),
        ]);

        $activeContainer = Container::factory()->create(['code' => 'BBBB2222222']);
        Movement::factory()->for($activeContainer)->create([
            'started_at' => now()->subDays(2),
            'finished_at' => now()->subDay(),
        ]);

        $neverMoved = Container::factory()->create(['code' => 'CCCC3333333']);

        $response = $this->getJson('/api/reports/idle-containers?days=30')->assertOk();
        $codes = collect($response->json('data'))->pluck('code');

        $this->assertContains('AAAA1111111', $codes);
        $this->assertContains('CCCC3333333', $codes);
        $this->assertNotContains('BBBB2222222', $codes);

        $neverMovedRow = collect($response->json('data'))->firstWhere('code', 'CCCC3333333');
        $this->assertNull($neverMovedRow['last_movement_at']);
    }

    public function test_idle_containers_validates_days_parameter(): void
    {
        $this->getJson('/api/reports/idle-containers?days=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('days');
    }
}

<?php

namespace Tests\Feature;

use App\Enums\ContainerStatus;
use App\Models\Client;
use App\Models\Container;
use App\Models\Movement;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContainerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_a_container(): void
    {
        $client = Client::factory()->create();
        $warehouse = Warehouse::factory()->create();

        $response = $this->postJson('/api/containers', [
            'client_id' => $client->id,
            'warehouse_id' => $warehouse->id,
            'code' => 'MSCU1234567',
            'type' => '40hc',
            'gross_weight_kg' => 24500.50,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.code', 'MSCU1234567')
            ->assertJsonPath('data.status', 'disponivel')
            ->assertJsonPath('data.client.id', $client->id)
            ->assertJsonPath('data.warehouse.id', $warehouse->id);

        $this->assertDatabaseHas('containers', ['code' => 'MSCU1234567', 'type' => '40hc']);
    }

    public function test_rejects_duplicate_container_code(): void
    {
        Container::factory()->create(['code' => 'MSCU1234567']);

        $this->postJson('/api/containers', [
            'client_id' => Client::factory()->create()->id,
            'code' => 'MSCU1234567',
            'type' => '20ft',
        ])->assertUnprocessable()->assertJsonValidationErrors('code');
    }

    public function test_rejects_code_outside_iso_format(): void
    {
        $this->postJson('/api/containers', [
            'client_id' => Client::factory()->create()->id,
            'code' => 'container-1',
            'type' => '20ft',
        ])->assertUnprocessable()->assertJsonValidationErrors('code');
    }

    public function test_lists_containers_with_filters_and_pagination(): void
    {
        $client = Client::factory()->create();
        Container::factory()->count(3)->for($client)->create();
        Container::factory()->inOperation()->create(['code' => 'TCLU7654321']);
        Container::factory()->count(2)->create();

        $this->getJson('/api/containers?client_id='.$client->id)
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.total', 3);

        $this->getJson('/api/containers?status=em_operacao')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'TCLU7654321');

        $this->getJson('/api/containers?search=tclu765')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/containers?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.per_page', 2);
    }

    public function test_shows_a_container_with_open_movement(): void
    {
        $container = Container::factory()->inOperation()->create();
        Movement::factory()->open()->for($container)->create();

        $this->getJson('/api/containers/'.$container->id)
            ->assertOk()
            ->assertJsonPath('data.id', $container->id)
            ->assertJsonPath('data.open_movement.status', 'aberta');
    }

    public function test_returns_404_for_missing_container(): void
    {
        $this->getJson('/api/containers/99999')->assertNotFound();
    }

    public function test_updates_a_container_keeping_its_own_code(): void
    {
        $container = Container::factory()->create(['code' => 'MSCU1234567']);

        $this->patchJson('/api/containers/'.$container->id, [
            'code' => 'MSCU1234567',
            'status' => ContainerStatus::Inativo->value,
        ])->assertOk()->assertJsonPath('data.status', 'inativo');

        $this->assertDatabaseHas('containers', [
            'id' => $container->id,
            'status' => 'inativo',
        ]);
    }

    public function test_rejects_update_to_another_containers_code(): void
    {
        Container::factory()->create(['code' => 'MSCU1234567']);
        $other = Container::factory()->create(['code' => 'TCLU7654321']);

        $this->patchJson('/api/containers/'.$other->id, ['code' => 'MSCU1234567'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');
    }

    public function test_deletes_a_container_without_movements(): void
    {
        $container = Container::factory()->create();

        $this->deleteJson('/api/containers/'.$container->id)->assertNoContent();

        $this->assertDatabaseMissing('containers', ['id' => $container->id]);
    }

    public function test_refuses_to_delete_a_container_with_movement_history(): void
    {
        $container = Container::factory()->create();
        Movement::factory()->for($container)->create();

        $this->deleteJson('/api/containers/'.$container->id)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('container');

        $this->assertDatabaseHas('containers', ['id' => $container->id]);
    }
}

<?php

namespace App\Services;

use App\Enums\ContainerStatus;
use App\Enums\MovementStatus;
use App\Models\Container;
use App\Models\Movement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MovementService
{
    /**
     * Registra uma movimentação dentro de transação.
     *
     * Regra central: um container não pode ter duas movimentações abertas
     * ao mesmo tempo. O lockForUpdate trava a linha do container ate o fim
     * da transação, então duas requisições simultâneas não furam a regra.
     *
     * @param  array{container_id:int, warehouse_id:int, origin_warehouse_id?:int|null, type:string, started_at?:string|null, notes?:string|null}  $data
     */
    public function register(array $data): Movement
    {
        return DB::transaction(function () use ($data) {
            $container = Container::query()
                ->lockForUpdate()
                ->findOrFail($data['container_id']);

            $hasOpenMovement = $container->movements()
                ->where('status', MovementStatus::Aberta)
                ->exists();

            if ($hasOpenMovement) {
                throw ValidationException::withMessages([
                    'container_id' => 'Este contêiner já possui uma movimentação aberta. Feche a movimentação atual antes de registrar outra.',
                ]);
            }

            $container->update([
                'warehouse_id' => $data['warehouse_id'],
                'status' => ContainerStatus::EmOperacao,
            ]);

            return Movement::create([
                'container_id' => $container->id,
                'warehouse_id' => $data['warehouse_id'],
                'origin_warehouse_id' => $data['origin_warehouse_id'] ?? null,
                'type' => $data['type'],
                'status' => MovementStatus::Aberta,
                'started_at' => $data['started_at'] ?? now(),
                'notes' => $data['notes'] ?? null,
            ]);
        });
    }

    public function close(Movement $movement): Movement
    {
        return DB::transaction(function () use ($movement) {
            $movement = Movement::query()->lockForUpdate()->findOrFail($movement->id);

            if ($movement->status === MovementStatus::Fechada) {
                throw ValidationException::withMessages([
                    'movement' => 'Esta movimentação já está fechada.',
                ]);
            }

            $movement->update([
                'status' => MovementStatus::Fechada,
                'finished_at' => now(),
            ]);

            $movement->container()->update([
                'status' => ContainerStatus::Disponivel,
            ]);

            return $movement->fresh();
        });
    }
}

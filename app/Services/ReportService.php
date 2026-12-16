<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Relatórios agregados com query builder.
 *
 * As queries usam apenas SQL padrão (JOIN, GROUP BY, HAVING, CASE WHEN,
 * LEFT JOIN), então rodam igual em SQLite, MySQL e PostgreSQL.
 */
class ReportService
{
    /**
     * Movimentacoes por cliente, com filtro opcional de periodo e
     * mínimo de movimentações (HAVING, porque filtra depois de agregar).
     */
    public function movementsByClient(int $minMovements = 1, ?string $from = null, ?string $to = null): Collection
    {
        return DB::table('clients')
            ->join('containers', 'containers.client_id', '=', 'clients.id')
            ->join('movements', 'movements.container_id', '=', 'containers.id')
            ->when($from, fn ($q) => $q->where('movements.started_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('movements.started_at', '<=', $to))
            ->select([
                'clients.id as client_id',
                'clients.name as client_name',
                DB::raw('COUNT(DISTINCT containers.id) as total_containers'),
                DB::raw('COUNT(movements.id) as total_movements'),
                DB::raw("SUM(CASE WHEN movements.status = 'aberta' THEN 1 ELSE 0 END) as open_movements"),
                DB::raw("SUM(CASE WHEN movements.type = 'entrada' THEN 1 ELSE 0 END) as entries"),
                DB::raw("SUM(CASE WHEN movements.type = 'saida' THEN 1 ELSE 0 END) as exits"),
                DB::raw("SUM(CASE WHEN movements.type = 'transferencia' THEN 1 ELSE 0 END) as transfers"),
            ])
            ->groupBy('clients.id', 'clients.name')
            ->havingRaw('COUNT(movements.id) >= ?', [$minMovements])
            ->orderByDesc('total_movements')
            ->get();
    }

    /**
     * Resumo operacional por armazém/terminal: volume total, abertas,
     * fechadas e containers atualmente no patio.
     */
    public function movementsByWarehouse(): Collection
    {
        return DB::table('warehouses')
            ->leftJoin('movements', 'movements.warehouse_id', '=', 'warehouses.id')
            ->select([
                'warehouses.id as warehouse_id',
                'warehouses.name as warehouse_name',
                'warehouses.code as warehouse_code',
                'warehouses.city',
                DB::raw('COUNT(movements.id) as total_movements'),
                DB::raw("SUM(CASE WHEN movements.status = 'aberta' THEN 1 ELSE 0 END) as open_movements"),
                DB::raw("SUM(CASE WHEN movements.status = 'fechada' THEN 1 ELSE 0 END) as closed_movements"),
                DB::raw('(SELECT COUNT(*) FROM containers WHERE containers.warehouse_id = warehouses.id) as containers_on_site'),
            ])
            ->groupBy('warehouses.id', 'warehouses.name', 'warehouses.code', 'warehouses.city')
            ->orderByDesc('total_movements')
            ->get();
    }

    /**
     * Containers parados: sem nenhuma movimentação iniciada nos últimos
     * N dias. LEFT JOIN com a condição de data no ON + IS NULL e o
     * padrão anti-join; container que nunca se moveu também aparece.
     */
    public function idleContainers(int $days = 30): Collection
    {
        $cutoff = now()->subDays($days)->toDateTimeString();

        return DB::table('containers')
            ->join('clients', 'clients.id', '=', 'containers.client_id')
            ->leftJoin('warehouses', 'warehouses.id', '=', 'containers.warehouse_id')
            ->leftJoin('movements', function ($join) use ($cutoff) {
                $join->on('movements.container_id', '=', 'containers.id')
                    ->where('movements.started_at', '>=', $cutoff);
            })
            ->whereNull('movements.id')
            ->select([
                'containers.id as container_id',
                'containers.code',
                'containers.type',
                'containers.status',
                'clients.name as client_name',
                'warehouses.name as warehouse_name',
                DB::raw('(SELECT MAX(m2.started_at) FROM movements m2 WHERE m2.container_id = containers.id) as last_movement_at'),
            ])
            ->orderBy('containers.code')
            ->get();
    }
}

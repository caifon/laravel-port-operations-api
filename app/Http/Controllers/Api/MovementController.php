<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMovementRequest;
use App\Http\Resources\MovementResource;
use App\Models\Movement;
use App\Services\MovementService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MovementController extends Controller
{
    public function __construct(private readonly MovementService $movements) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);

        $movements = Movement::query()
            ->with(['container.client', 'warehouse', 'originWarehouse'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->when($request->filled('container_id'), fn ($q) => $q->where('container_id', $request->integer('container_id')))
            ->when($request->filled('warehouse_id'), fn ($q) => $q->where('warehouse_id', $request->integer('warehouse_id')))
            ->startedBetween($request->query('from'), $request->query('to'))
            ->latest('started_at')
            ->paginate($perPage)
            ->withQueryString();

        return MovementResource::collection($movements);
    }

    public function store(StoreMovementRequest $request): MovementResource
    {
        $movement = $this->movements->register($request->validated());

        return new MovementResource(
            $movement->load(['container.client', 'warehouse', 'originWarehouse'])
        );
    }

    public function close(Movement $movement): MovementResource
    {
        $closed = $this->movements->close($movement);

        return new MovementResource(
            $closed->load(['container.client', 'warehouse', 'originWarehouse'])
        );
    }
}

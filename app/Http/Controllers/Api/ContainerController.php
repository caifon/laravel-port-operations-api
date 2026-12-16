<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContainerRequest;
use App\Http\Requests\UpdateContainerRequest;
use App\Http\Resources\ContainerResource;
use App\Models\Container;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class ContainerController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);

        $containers = Container::query()
            // Eager loading: 3 queries no total, nao 1 + N por container.
            ->with(['client', 'warehouse', 'openMovement'])
            ->when($request->filled('status'), fn ($q) => $q->byStatus($request->string('status')))
            ->when($request->filled('client_id'), fn ($q) => $q->where('client_id', $request->integer('client_id')))
            ->when($request->filled('warehouse_id'), fn ($q) => $q->where('warehouse_id', $request->integer('warehouse_id')))
            ->when($request->filled('search'), fn ($q) => $q->searchCode($request->string('search')))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return ContainerResource::collection($containers);
    }

    public function store(StoreContainerRequest $request): ContainerResource
    {
        $container = Container::create($request->validated());

        return new ContainerResource($container->load(['client', 'warehouse']));
    }

    public function show(Container $container): ContainerResource
    {
        return new ContainerResource($container->load(['client', 'warehouse', 'openMovement']));
    }

    public function update(UpdateContainerRequest $request, Container $container): ContainerResource
    {
        $container->update($request->validated());

        return new ContainerResource($container->fresh()->load(['client', 'warehouse', 'openMovement']));
    }

    public function destroy(Container $container): Response
    {
        if ($container->movements()->exists()) {
            throw ValidationException::withMessages([
                'container' => 'Contêiner com histórico de movimentações não pode ser excluído.',
            ]);
        }

        $container->delete();

        return response()->noContent();
    }
}

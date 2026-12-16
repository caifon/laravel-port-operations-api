<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function movementsByClient(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'min_movements' => ['sometimes', 'integer', 'min:1'],
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date', 'after_or_equal:from'],
        ]);

        return response()->json([
            'data' => $this->reports->movementsByClient(
                minMovements: (int) ($validated['min_movements'] ?? 1),
                from: $validated['from'] ?? null,
                to: $validated['to'] ?? null,
            ),
        ]);
    }

    public function movementsByWarehouse(): JsonResponse
    {
        return response()->json([
            'data' => $this->reports->movementsByWarehouse(),
        ]);
    }

    public function idleContainers(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'days' => ['sometimes', 'integer', 'min:1', 'max:365'],
        ]);

        return response()->json([
            'data' => $this->reports->idleContainers((int) ($validated['days'] ?? 30)),
        ]);
    }
}

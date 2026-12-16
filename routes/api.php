<?php

use App\Http\Controllers\Api\ContainerController;
use App\Http\Controllers\Api\MovementController;
use App\Http\Controllers\Api\ReportController;
use Illuminate\Support\Facades\Route;

Route::apiResource('containers', ContainerController::class);

Route::get('movements', [MovementController::class, 'index']);
Route::post('movements', [MovementController::class, 'store']);
Route::patch('movements/{movement}/close', [MovementController::class, 'close']);

Route::prefix('reports')->group(function () {
    Route::get('movements-by-client', [ReportController::class, 'movementsByClient']);
    Route::get('movements-by-warehouse', [ReportController::class, 'movementsByWarehouse']);
    Route::get('idle-containers', [ReportController::class, 'idleContainers']);
});

<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ShipmentController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:60,1')->group(function () {
    Route::post('/tokens', [AuthController::class, 'token'])->middleware('throttle:10,1');
    Route::get('/tracking/{code}', [ShipmentController::class, 'track']);
    Route::post('/quote', [ShipmentController::class, 'quote']);
});

Route::middleware(['auth:sanctum', 'role:customer,receptionist,admin'])->group(function () {
    Route::delete('/tokens/current', [AuthController::class, 'revoke']);
    Route::get('/shipments', [ShipmentController::class, 'index']);
    Route::post('/shipments', [ShipmentController::class, 'store']);
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show']);
    Route::put('/shipments/{shipment}', [ShipmentController::class, 'update']);
    Route::post('/shipments/{shipment}/cancel', [ShipmentController::class, 'cancel']);
});

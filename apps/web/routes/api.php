<?php

use App\Http\Controllers\Api\Internal\WaEngineEventController;
use App\Http\Controllers\Api\V1\ContactApiController;
use App\Http\Controllers\Api\V1\DeviceApiController;
use App\Http\Controllers\Api\V1\MessageApiController;
use App\Http\Controllers\Api\V1\NumberCheckApiController;
use Illuminate\Support\Facades\Route;

// Endpoint internal untuk callback dari Go wa-engine (diamankan dengan X-Node-Secret)
Route::post('/internal/wa-events', [WaEngineEventController::class, 'handle'])
    ->name('api.internal.wa-events');

// Public Clean JSON REST API v1 (diamankan dengan Bearer <DEVICE_API_TOKEN>)
Route::prefix('v1')
    ->middleware(['device.token', 'throttle:120,1'])
    ->group(function (): void {
        Route::get('/device', [DeviceApiController::class, 'show'])->name('api.v1.device.show');

        Route::get('/messages', [MessageApiController::class, 'index'])->name('api.v1.messages.index');
        Route::post('/messages', [MessageApiController::class, 'store'])->name('api.v1.messages.store');
        Route::get('/messages/{id}', [MessageApiController::class, 'show'])->name('api.v1.messages.show');

        Route::post('/numbers/check', [NumberCheckApiController::class, 'check'])->name('api.v1.numbers.check');

        Route::get('/contacts', [ContactApiController::class, 'index'])->name('api.v1.contacts.index');
        Route::post('/contacts', [ContactApiController::class, 'store'])->name('api.v1.contacts.store');
    });

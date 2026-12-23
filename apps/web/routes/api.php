<?php

use App\Http\Controllers\Api\Internal\WaEngineEventController;
use App\Http\Controllers\Api\V1\ContactApiController;
use App\Http\Controllers\Api\V1\DeviceApiController;
use App\Http\Controllers\Api\V1\GroupApiController;
use App\Http\Controllers\Api\V1\MessageApiController;
use App\Http\Controllers\Api\V1\NumberCheckApiController;
use App\Http\Controllers\Api\Webhooks\ChatwootWebhookController;
use App\Http\Controllers\Api\Webhooks\XenditWebhookController;
use Illuminate\Support\Facades\Route;

// Endpoint internal untuk callback dari Go wa-engine (diamankan dengan X-Node-Secret)
Route::post('/internal/wa-events', [WaEngineEventController::class, 'handle'])
    ->name('api.internal.wa-events');

// Webhook callback pembayaran dari Xendit (diamankan dengan x-callback-token)
Route::post('/webhooks/xendit', [XenditWebhookController::class, 'handle'])
    ->name('api.webhooks.xendit');

// Webhook callback balasan agen dari Chatwoot ke WhatsApp
Route::post('/webhooks/chatwoot/{device}', [ChatwootWebhookController::class, 'handle'])
    ->name('api.webhooks.chatwoot');

// Public Clean JSON REST API v1 (diamankan dengan Bearer <DEVICE_API_TOKEN>)
Route::prefix('v1')
    ->middleware(['device.token', 'throttle:120,1'])
    ->group(function (): void {
        Route::get('/device', [DeviceApiController::class, 'show'])->name('api.v1.device.show');
        Route::post('/device/reconnect', [DeviceApiController::class, 'reconnect'])->name('api.v1.device.reconnect');

        Route::get('/groups', [GroupApiController::class, 'index'])->name('api.v1.groups.index');
        Route::post('/groups', [GroupApiController::class, 'store'])->name('api.v1.groups.store');
        Route::post('/groups/join', [GroupApiController::class, 'join'])->name('api.v1.groups.join');
        Route::get('/groups/{jid}', [GroupApiController::class, 'show'])->name('api.v1.groups.show');
        Route::patch('/groups/{jid}', [GroupApiController::class, 'update'])->name('api.v1.groups.update');
        Route::patch('/groups/{jid}/settings', [GroupApiController::class, 'settings'])->name('api.v1.groups.settings');
        Route::post('/groups/{jid}/participants', [GroupApiController::class, 'participants'])->name('api.v1.groups.participants');
        Route::get('/groups/{jid}/invite-link', [GroupApiController::class, 'inviteLink'])->name('api.v1.groups.invite-link');
        Route::post('/groups/{jid}/leave', [GroupApiController::class, 'leave'])->name('api.v1.groups.leave');
        Route::get('/contacts/{jid}/avatar', [DeviceApiController::class, 'avatar'])->name('api.v1.contacts.avatar');

        Route::get('/messages', [MessageApiController::class, 'index'])->name('api.v1.messages.index');
        Route::post('/messages', [MessageApiController::class, 'store'])->name('api.v1.messages.store');
        Route::post('/messages/read', [MessageApiController::class, 'markRead'])->name('api.v1.messages.read');
        Route::get('/messages/{id}', [MessageApiController::class, 'show'])->name('api.v1.messages.show');
        Route::post('/messages/{id}/revoke', [MessageApiController::class, 'revoke'])->name('api.v1.messages.revoke');
        Route::post('/messages/{id}/edit', [MessageApiController::class, 'edit'])->name('api.v1.messages.edit');
        Route::post('/messages/{id}/react', [MessageApiController::class, 'react'])->name('api.v1.messages.react');

        Route::post('/numbers/check', [NumberCheckApiController::class, 'check'])->name('api.v1.numbers.check');

        Route::get('/contacts', [ContactApiController::class, 'index'])->name('api.v1.contacts.index');
        Route::post('/contacts', [ContactApiController::class, 'store'])->name('api.v1.contacts.store');
        Route::post('/contacts/sync', [ContactApiController::class, 'sync'])->name('api.v1.contacts.sync');
    });

<?php

use App\Http\Controllers\MessageMediaController;
use App\Models\Plan;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $registrationEnabled = (bool) config('wagateway.registration_enabled', false);
    $publicPlans = $registrationEnabled
        ? Plan::query()->where('is_public', true)->where('is_active', true)->orderBy('price_monthly')->get()
        : collect();

    return view('welcome', [
        'registrationEnabled' => $registrationEnabled,
        'publicPlans' => $publicPlans,
    ]);
});

Route::middleware('auth')->group(function (): void {
    Route::get('/media/messages/{message}', [MessageMediaController::class, 'show'])
        ->name('messages.media');
});

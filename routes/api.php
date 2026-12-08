<?php

use App\Http\Controllers\Api\SyncController;
use App\Http\Middleware\SyncKey;
use Illuminate\Support\Facades\Route;

/* The Point Member Sync app on a store's own PC (no session, no CSRF: key only). */
Route::prefix('sync')->middleware([SyncKey::class, 'throttle:600,1'])->group(function () {
    Route::get('ping', [SyncController::class, 'ping']);
    Route::post('push', [SyncController::class, 'push']);
    Route::post('report', [SyncController::class, 'report']);
});

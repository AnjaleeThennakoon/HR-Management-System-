<?php

use App\Leave\IO\Http\Controllers\LeaveController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('leaves', LeaveController::class)->except(['show'])->parameters(['leaves' => 'leave']);
    Route::get('/leaves/balance', [LeaveController::class, 'LeaveBalance']);
    Route::post('/leaves/approval', [LeaveController::class, 'LeaveAuthorizer']);

    Route::get('/leaves/pending-count', [LeaveController::class, 'pendingCount']);

});

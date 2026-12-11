<?php

use App\Attendance\IO\Http\Controllers\AttendanceController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {

    Route::apiResource('attendance', AttendanceController::class)->except(['show']);
    Route::post('/attendance/upload', [AttendanceController::class, 'upload']);
    Route::get('/attendance/imports/{id}/status', [AttendanceController::class, 'importStatus']);
    Route::get('/attendance/monthly-report', [AttendanceController::class, 'monthlyReport']);
    Route::post('/attendance/finalize-month', [AttendanceController::class, 'finalizedMonth']);

});

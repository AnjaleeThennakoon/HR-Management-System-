<?php

use App\Report\IO\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {

    Route::get('/reports/daily/{date?}', [ReportController::class, 'show']);
    Route::get('/reports/monthly/{month?}', [ReportController::class, 'monthlyReport']);
    Route::get('/reports/leave/{month?}', [ReportController::class, 'leaveMonthlyReport']);
    Route::get('/reports/late-hours/{dateRange?}', [ReportController::class, 'lateHoursReport']);

});



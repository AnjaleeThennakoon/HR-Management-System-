<?php

use App\SalaryAdvanced\IO\Http\Controllers\SalaryAdvancedController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/salaryAdvanced', [SalaryAdvancedController::class, 'list']);
    Route::post('/salaryAdvanced', [SalaryAdvancedController::class, 'store']);
    Route::put('/salaryAdvanced/{salaryAdvanced}', [SalaryAdvancedController::class, 'update']);
    Route::patch('/salaryAdvanced/{salaryAdvanced}', [SalaryAdvancedController::class, 'update']);
    Route::delete('/salaryAdvanced/{salaryAdvanced}', [SalaryAdvancedController::class, 'destroy']);
});

<?php

use App\Payroll\IO\Http\Controllers\PayrollController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/payrolls', [PayrollController::class, 'index']);
    Route::post('/payrolls', [PayrollController::class, 'store']);
    Route::post('/payrolls/generate', [PayrollController::class, 'generatePayroll']);
});

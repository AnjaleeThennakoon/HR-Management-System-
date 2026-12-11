<?php


use App\Employee\IO\Http\Controllers\EmployeeController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('employees', EmployeeController::class)->except(['show']);
});

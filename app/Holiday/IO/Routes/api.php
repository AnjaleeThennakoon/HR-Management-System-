<?php
use App\Holiday\IO\Http\Controllers\HolidayController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('holidays', HolidayController::class)->except(['show']);

});

<?php

use App\Dashboard\IO\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {

    Route::get('/dashboard', DashboardController::class);

});

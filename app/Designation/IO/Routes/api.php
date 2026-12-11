<?php

use App\Designation\IO\Http\Controllers\DesignationController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('designations', DesignationController::class)->except(['show']);
});

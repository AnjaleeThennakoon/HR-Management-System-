<?php

use App\Auth\IO\Http\AuthController;
use App\Auth\IO\Http\ProfileController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [ProfileController::class, 'admin']);
    Route::get('/profile', [ProfileController::class, 'admin']);

});

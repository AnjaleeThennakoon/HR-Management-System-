<?php

use App\Support\Modules\ModuleRouteLoader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

app(ModuleRouteLoader::class)->requireApiRoutes();

<?php

use App\Support\Modules\ModuleRouteLoader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$redirectToLanding = function (Request $request) {
    if (! $request->user()) {
        return redirect()->route('login');
    }

    return redirect('/dashboard');
};

Route::get('/', $redirectToLanding)->middleware('auth');

app(ModuleRouteLoader::class)->requireWebRoutes();

Route::fallback(function () {
    return view('welcome');
});

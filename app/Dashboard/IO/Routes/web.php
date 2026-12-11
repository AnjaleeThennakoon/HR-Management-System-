<?php

use Illuminate\Support\Facades\Route;

Route::get('/dashboard', function () {
    return view('welcome', ['page' => 'views/DashbordView']);
})->name('dashboard');

<?php

use Illuminate\Support\Facades\Route;

Route::get('/login', function () {
    return view('welcome', ['page' => 'pages/Auth/LoginView']);
})->name('login');

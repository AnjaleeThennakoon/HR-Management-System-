<?php

use Illuminate\Support\Facades\Route;

Route::get('/employees', function () {
    return view('welcome');
})->name('employees.index');

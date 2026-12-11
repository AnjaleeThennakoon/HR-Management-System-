<?php

use Illuminate\Support\Facades\Route;

Route::get('/departments', function () {
    return view('welcome');
})->name('departments.index');

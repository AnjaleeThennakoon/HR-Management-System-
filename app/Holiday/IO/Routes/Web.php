<?php

use Illuminate\Support\Facades\Route;

Route::get('/holidays', function () {
    return view('welcome');
})->name('holidays.index');

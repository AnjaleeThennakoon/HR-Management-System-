<?php

use Illuminate\Support\Facades\Route;

Route::get('/designations', function () {
    return view('welcome');
})->name('designations.index');

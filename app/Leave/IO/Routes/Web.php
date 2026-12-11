<?php

use Illuminate\Support\Facades\Route;

Route::get('/leaves', function () {
    return view('welcome');
})->name('leaves.index');

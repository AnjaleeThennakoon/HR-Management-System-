<?php

use Illuminate\Support\Facades\Route;

Route::get('/payroll', function () {
    return view('welcome');
})->name('payroll.index');

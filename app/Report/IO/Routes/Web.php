<?php

use Illuminate\Support\Facades\Route;

Route::get('/reports/daily', function () {
    return view('welcome');
})->name('reports.daily');

Route::get('/reports/monthly', function () {
    return view('welcome');
})->name('reports.monthly');

Route::get('/reports/monthly-leave', function () {
    return view('welcome');
})->name('reports.monthly-leave');

Route::get('/reports/late-hours', function () {
    return view('welcome');
})->name('reports.late-hours');

<?php

use Illuminate\Support\Facades\Route;

Route::get('/reports/daily', function () {
    return view('welcome', ['page' => 'pages/Report/DailyReport', 'adminOnly' => true]);
})->name('reports.daily');

Route::get('/reports/monthly', function () {
    return view('welcome', ['page' => 'pages/Report/monthlyReport', 'adminOnly' => true]);
})->name('reports.monthly');

Route::get('/reports/monthly-leave', function () {
    return view('welcome', ['page' => 'pages/Report/MonthlyLeave', 'adminOnly' => true]);
})->name('reports.monthly-leave');

Route::get('/reports/late-hours', function () {
    return view('welcome', ['page' => 'pages/Report/LateHours', 'adminOnly' => true]);
})->name('reports.late-hours');

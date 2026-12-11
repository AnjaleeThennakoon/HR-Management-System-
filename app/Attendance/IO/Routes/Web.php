<?php

use Illuminate\Support\Facades\Route;

Route::get('/attendance', function () {
    return view('welcome');
})->name('attendance.index');

Route::get('/attendance/monthly-report', function () {
    return view('welcome');
})->name('attendance.monthly-report');

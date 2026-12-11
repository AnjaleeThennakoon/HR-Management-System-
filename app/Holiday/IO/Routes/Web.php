<?php

use Illuminate\Support\Facades\Route;

Route::get('/holidays', function () {
    return view('welcome', ['page' => 'pages/Holidays/HolidaysView']);
})->name('holidays.index');

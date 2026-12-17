<?php

use Illuminate\Support\Facades\Route;

Route::get('/salaryAdvanced', function () {
    return view('welcome', ['page' => 'pages/SalaryAdvanced/SalaryAdvancedView']);
})->name('salaryAdvanced.index');

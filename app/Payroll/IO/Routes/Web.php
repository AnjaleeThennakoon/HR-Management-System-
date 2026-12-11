<?php

use Illuminate\Support\Facades\Route;

Route::get('/payroll', function () {
    return view('welcome', ['page' => 'pages/Payroll/PayrollView']);
})->name('payroll.index');

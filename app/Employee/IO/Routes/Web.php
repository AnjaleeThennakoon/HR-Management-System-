<?php

use Illuminate\Support\Facades\Route;

Route::get('/employees', function () {
    return view('welcome', ['page' => 'pages/Employee/EmployeeView']);
})->name('employees.index');

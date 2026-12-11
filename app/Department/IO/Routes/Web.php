<?php

use Illuminate\Support\Facades\Route;

Route::get('/departments', function () {
    return view('welcome', ['page' => 'pages/Departments/DepartmentsView', 'adminOnly' => true]);
})->name('departments.index');
